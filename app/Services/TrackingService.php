<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TrackingService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogService,
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Validate lifecycle transition against deterministic state machine rules.
     */
    public function assertValidTransition(string $currentStatus, string $nextStatus): void
    {
        $transitions = config('cargotrace.transitions', []);

        if ($currentStatus === Shipment::STATUS_DELIVERED) {
            throw new BusinessRuleException(
                'Shipment is already in terminal status DELIVERED and cannot transition to another status.',
                422,
                ['status' => ['DELIVERED is a terminal status and cannot be changed.']]
            );
        }

        $allowed = $transitions[$currentStatus] ?? [];
        if (! in_array($nextStatus, $allowed, true)) {
            $allowedText = empty($allowed) ? 'none' : implode(', ', $allowed);
            throw new BusinessRuleException(
                "Invalid status transition from {$currentStatus} to {$nextStatus}. Allowed next status: {$allowedText}.",
                422,
                ['status' => ["Invalid transition from {$currentStatus} to {$nextStatus}."]]
            );
        }
    }

    /**
     * Append a new historical tracking event without mutating or deleting prior events.
     */
    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $shipment->refresh();
            $nextStatus = $data['status'];

            $this->assertValidTransition($shipment->current_status, $nextStatus);

            $occurredAt = Carbon::parse($data['occurred_at']);
            $latestEvent = $shipment->trackingEvents()->reorder('occurred_at', 'desc')->orderByDesc('id')->first();

            if ($latestEvent && $occurredAt->lt($latestEvent->occurred_at)) {
                throw new BusinessRuleException(
                    'Tracking event timestamp cannot be earlier than the latest recorded event (' . $latestEvent->occurred_at->toDateTimeString() . ').',
                    422,
                    ['occurred_at' => ['Event timestamp must preserve chronological order (>= latest event).']]
                );
            }

            $locationName = $data['location_name'] ?? null;
            $latitude = $data['latitude'] ?? null;
            $longitude = $data['longitude'] ?? null;

            if (! empty($data['location_id'])) {
                $location = Location::find($data['location_id']);
                if ($location) {
                    $locationName = $locationName ?: "{$location->name}, {$location->city}";
                    $latitude = $latitude ?? $location->latitude;
                    $longitude = $longitude ?? $location->longitude;
                }
            }

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
                'status' => $nextStatus,
                'occurred_at' => $occurredAt,
                'location_id' => $data['location_id'] ?? null,
                'location_name' => $locationName,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => $data['description'],
                'created_by' => $actor->id,
            ]);

            $oldSnapshot = [
                'current_status' => $shipment->current_status,
                'current_location' => $shipment->current_location,
                'estimated_arrival' => $shipment->estimated_arrival?->toDateTimeString(),
            ];

            $shipment->current_status = $nextStatus;
            $shipment->current_location = $locationName;

            if ($nextStatus === Shipment::STATUS_PICKED_UP && ! $shipment->actual_departure) {
                $shipment->actual_departure = $occurredAt;
            }

            if ($nextStatus === Shipment::STATUS_DELIVERED) {
                $shipment->actual_arrival = $occurredAt;
                if (empty($data['estimated_arrival'])) {
                    $shipment->estimated_arrival = $occurredAt;
                }
            }

            if (! empty($data['estimated_arrival'])) {
                $shipment->estimated_arrival = Carbon::parse($data['estimated_arrival']);
            }

            $this->etaService->applyToShipment($shipment);
            $shipment->save();

            $this->auditLogService->log(
                $actor,
                'TRACKING_EVENT_ADDED',
                'Shipment',
                $shipment->id,
                "Added tracking event {$nextStatus} at {$locationName} for shipment {$shipment->shipment_number}.",
                $oldSnapshot,
                [
                    'current_status' => $shipment->current_status,
                    'current_location' => $shipment->current_location,
                    'estimated_arrival' => $shipment->estimated_arrival?->toDateTimeString(),
                    'is_delayed' => $shipment->is_delayed,
                ]
            );

            $this->notificationService->notifyUser(
                $shipment->customer_id,
                'TRACKING_UPDATE',
                "Shipment {$shipment->shipment_number}: {$nextStatus}",
                "Your shipment is now {$nextStatus} at {$locationName}. {$data['description']}",
                $shipment
            );

            return $event->load(['location', 'creator']);
        });
    }
}
