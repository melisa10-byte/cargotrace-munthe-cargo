<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ExceptionService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly AuditLogService $auditLogService,
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Report a new exception on a shipment, record an exception marker on the tracking timeline,
     * optionally revise ETA, and notify stakeholders.
     */
    public function reportException(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $detectedAt = ! empty($data['detected_at'])
                ? Carbon::parse($data['detected_at'])
                : now();

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => $data['exception_type'],
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => 'OPEN',
                'title' => $data['title'],
                'description' => $data['description'],
                'detected_at' => $detectedAt,
                'reported_by' => $actor->id,
            ]);

            $latestEvent = $shipment->trackingEvents()->reorder('occurred_at', 'desc')->orderByDesc('id')->first();
            $eventTime = $latestEvent && $detectedAt->lt($latestEvent->occurred_at)
                ? $latestEvent->occurred_at->copy()->addSecond()
                : $detectedAt;

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => TrackingEvent::TYPE_EXCEPTION,
                'status' => $shipment->current_status,
                'occurred_at' => $eventTime,
                'location_id' => $latestEvent?->location_id,
                'location_name' => $data['location_name'] ?? $shipment->current_location ?? 'In Transit',
                'latitude' => $latestEvent?->latitude,
                'longitude' => $latestEvent?->longitude,
                'description' => "[EXCEPTION: {$exception->exception_type} | {$exception->severity}] {$exception->title} - {$exception->description}",
                'created_by' => $actor->id,
            ]);

            if (! empty($data['estimated_arrival'])) {
                $shipment->estimated_arrival = Carbon::parse($data['estimated_arrival']);
                $this->etaService->applyToShipment($shipment);
                $shipment->save();
            }

            $this->auditLogService->log(
                $actor,
                'EXCEPTION_REPORTED',
                'ShipmentException',
                $exception->id,
                "Reported {$exception->exception_type} ({$exception->severity}) on shipment {$shipment->shipment_number}.",
                null,
                $exception->only(['shipment_id', 'exception_type', 'severity', 'status', 'title'])
            );

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                'EXCEPTION_REPORTED',
                "Exception on {$shipment->shipment_number}: {$exception->exception_type}",
                "{$exception->title} ({$exception->severity}). {$exception->description}",
                $actor->id
            );

            return $exception->load(['shipment', 'reporter']);
        });
    }

    /**
     * Update exception status (OPEN -> INVESTIGATING -> RESOLVED) with workflow validation.
     */
    public function updateException(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            $oldValues = $exception->only(['status', 'severity', 'resolution_notes', 'resolved_at']);
            $nextStatus = $data['status'] ?? $exception->status;

            if ($nextStatus !== $exception->status) {
                $transitions = config('cargotrace.exception_transitions', []);
                $allowed = $transitions[$exception->status] ?? [];
                if (! in_array($nextStatus, $allowed, true)) {
                    throw new BusinessRuleException(
                        "Invalid exception status transition from {$exception->status} to {$nextStatus}.",
                        422,
                        ['status' => ["Cannot transition exception from {$exception->status} to {$nextStatus}."]]
                    );
                }
            }

            $exception->status = $nextStatus;
            if (! empty($data['severity'])) {
                $exception->severity = $data['severity'];
            }
            if (array_key_exists('resolution_notes', $data)) {
                $exception->resolution_notes = $data['resolution_notes'];
            }

            if ($nextStatus === 'RESOLVED') {
                $exception->resolved_at = ! empty($data['resolved_at'])
                    ? Carbon::parse($data['resolved_at'])
                    : now();
                $exception->resolved_by = $actor->id;
            }

            $exception->save();

            $this->auditLogService->log(
                $actor,
                'EXCEPTION_UPDATED',
                'ShipmentException',
                $exception->id,
                "Updated exception #{$exception->id} on shipment {$exception->shipment->shipment_number} to {$exception->status}.",
                $oldValues,
                $exception->only(['status', 'severity', 'resolution_notes', 'resolved_at'])
            );

            $this->notificationService->notifyUser(
                $exception->shipment->customer_id,
                'EXCEPTION_UPDATED',
                "Exception Update on {$exception->shipment->shipment_number}",
                "Exception '{$exception->title}' status is now {$exception->status}.",
                $exception->shipment
            );

            return $exception->load(['shipment', 'reporter', 'resolver']);
        });
    }
}
