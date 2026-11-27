<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShipmentService
{
    public function __construct(
        private readonly EtaService $etaService,
        private readonly TrackingService $trackingService,
        private readonly AuditLogService $auditLogService,
        private readonly NotificationService $notificationService
    ) {}

    /**
     * List shipments with role-based scoping, search, multi-filters, sorting, and pagination.
     */
    public function listShipments(User $user, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = Shipment::query()
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->withCount('openExceptions');

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['status'])) {
            $query->where('current_status', $filters['status']);
        }

        if (! empty($filters['carrier_id'])) {
            $query->where('carrier_id', (int) $filters['carrier_id']);
        }

        if (! empty($filters['origin_location_id'])) {
            $query->where('origin_location_id', (int) $filters['origin_location_id']);
        }

        if (! empty($filters['destination_location_id'])) {
            $query->where('destination_location_id', (int) $filters['destination_location_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('expected_departure', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('expected_arrival', '<=', $filters['date_to']);
        }

        if (isset($filters['delayed']) && $filters['delayed'] !== '') {
            if (in_array($filters['delayed'], ['1', 'true', 'delayed', 1, true], true)) {
                $query->where('is_delayed', true);
            } elseif (in_array($filters['delayed'], ['0', 'false', 'on_time', 0, false], true)) {
                $query->where('is_delayed', false);
            }
        }

        $allowedSorts = [
            'shipment_number',
            'current_status',
            'expected_departure',
            'expected_arrival',
            'estimated_arrival',
            'delay_hours',
            'created_at',
        ];

        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true)
            ? $filters['sort_by']
            : 'created_at';
        $sortDir = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDir);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Create a new shipment along with optional cargo items and initial CREATED tracking event.
     */
    public function createShipment(array $data, User $actor): Shipment
    {
        if ((int) $data['origin_location_id'] === (int) $data['destination_location_id']) {
            throw new BusinessRuleException(
                'Origin and destination locations must be different.',
                422,
                ['destination_location_id' => ['Destination must differ from origin location.']]
            );
        }

        return DB::transaction(function () use ($data, $actor) {
            $origin = Location::findOrFail($data['origin_location_id']);

            $shipmentNumber = ! empty($data['shipment_number'])
                ? strtoupper(trim($data['shipment_number']))
                : $this->generateShipmentNumber();

            $expectedDeparture = Carbon::parse($data['expected_departure']);
            $expectedArrival = Carbon::parse($data['expected_arrival']);
            $estimatedArrival = ! empty($data['estimated_arrival'])
                ? Carbon::parse($data['estimated_arrival'])
                : $expectedArrival->copy();

            $shipment = new Shipment([
                'shipment_number' => $shipmentNumber,
                'reference_number' => $data['reference_number'] ?? null,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $data['origin_location_id'],
                'destination_location_id' => $data['destination_location_id'],
                'cargo_type' => $data['cargo_type'],
                'weight' => $data['weight'],
                'volume' => $data['volume'] ?? null,
                'expected_departure' => $expectedDeparture,
                'expected_arrival' => $expectedArrival,
                'estimated_arrival' => $estimatedArrival,
                'current_status' => Shipment::STATUS_CREATED,
                'current_location' => "{$origin->name}, {$origin->city}",
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->etaService->applyToShipment($shipment);
            $shipment->save();

            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    if (empty($item['item_name'])) {
                        continue;
                    }
                    $shipment->items()->create([
                        'item_name' => $item['item_name'],
                        'sku' => $item['sku'] ?? null,
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'unit' => $item['unit'] ?? 'PCS',
                        'weight' => (float) ($item['weight'] ?? 0),
                        'volume' => isset($item['volume']) && $item['volume'] !== '' ? (float) $item['volume'] : null,
                        'description' => $item['description'] ?? null,
                    ]);
                }
            }

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
                'status' => Shipment::STATUS_CREATED,
                'occurred_at' => now(),
                'location_id' => $origin->id,
                'location_name' => "{$origin->name}, {$origin->city}",
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'description' => 'Shipment record created in CargoTrace.',
                'created_by' => $actor->id,
            ]);

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_CREATED',
                'Shipment',
                $shipment->id,
                "Created shipment {$shipment->shipment_number}.",
                null,
                $shipment->only(['shipment_number', 'customer_id', 'carrier_id', 'current_status', 'expected_arrival'])
            );

            $this->notificationService->notifyUser(
                $shipment->customer_id,
                'SHIPMENT_CREATED',
                "New Shipment {$shipment->shipment_number}",
                "A new shipment ({$shipment->shipment_number}) has been created for your account.",
                $shipment
            );

            return $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'trackingEvents']);
        });
    }

    /**
     * Update shipment details while strictly enforcing lifecycle transition and ETA rules.
     */
    public function updateShipment(Shipment $shipment, array $data, User $actor): Shipment
    {
        $originId = (int) ($data['origin_location_id'] ?? $shipment->origin_location_id);
        $destId = (int) ($data['destination_location_id'] ?? $shipment->destination_location_id);

        if ($originId === $destId) {
            throw new BusinessRuleException(
                'Origin and destination locations must be different.',
                422,
                ['destination_location_id' => ['Destination must differ from origin location.']]
            );
        }

        return DB::transaction(function () use ($shipment, $data, $actor) {
            $oldValues = $shipment->only([
                'carrier_id', 'origin_location_id', 'destination_location_id',
                'cargo_type', 'weight', 'volume', 'expected_departure',
                'expected_arrival', 'estimated_arrival', 'current_status', 'is_delayed',
            ]);

            $statusChanged = false;
            $newStatus = $data['current_status'] ?? $shipment->current_status;
            if ($newStatus !== $shipment->current_status) {
                $this->trackingService->assertValidTransition($shipment->current_status, $newStatus);
                $statusChanged = true;
            }

            $shipment->fill([
                'reference_number' => $data['reference_number'] ?? $shipment->reference_number,
                'customer_id' => $data['customer_id'] ?? $shipment->customer_id,
                'carrier_id' => $data['carrier_id'] ?? $shipment->carrier_id,
                'origin_location_id' => $data['origin_location_id'] ?? $shipment->origin_location_id,
                'destination_location_id' => $data['destination_location_id'] ?? $shipment->destination_location_id,
                'cargo_type' => $data['cargo_type'] ?? $shipment->cargo_type,
                'weight' => $data['weight'] ?? $shipment->weight,
                'volume' => array_key_exists('volume', $data) ? $data['volume'] : $shipment->volume,
                'expected_departure' => isset($data['expected_departure']) ? Carbon::parse($data['expected_departure']) : $shipment->expected_departure,
                'expected_arrival' => isset($data['expected_arrival']) ? Carbon::parse($data['expected_arrival']) : $shipment->expected_arrival,
                'estimated_arrival' => isset($data['estimated_arrival']) ? Carbon::parse($data['estimated_arrival']) : $shipment->estimated_arrival,
                'current_status' => $newStatus,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $shipment->notes,
            ]);

            if ($statusChanged && $newStatus === Shipment::STATUS_DELIVERED && ! $shipment->actual_arrival) {
                $shipment->actual_arrival = now();
            }

            $this->etaService->applyToShipment($shipment);
            $shipment->save();

            if (isset($data['items']) && is_array($data['items'])) {
                $shipment->items()->delete();
                foreach ($data['items'] as $item) {
                    if (empty($item['item_name'])) {
                        continue;
                    }
                    $shipment->items()->create([
                        'item_name' => $item['item_name'],
                        'sku' => $item['sku'] ?? null,
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'unit' => $item['unit'] ?? 'PCS',
                        'weight' => (float) ($item['weight'] ?? 0),
                        'volume' => isset($item['volume']) && $item['volume'] !== '' ? (float) $item['volume'] : null,
                        'description' => $item['description'] ?? null,
                    ]);
                }
            }

            if ($statusChanged) {
                $location = $newStatus === Shipment::STATUS_DELIVERED
                    ? $shipment->destination()->first()
                    : $shipment->origin()->first();

                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'event_type' => TrackingEvent::TYPE_STATUS_UPDATE,
                    'status' => $newStatus,
                    'occurred_at' => now(),
                    'location_id' => $location?->id,
                    'location_name' => $location ? "{$location->name}, {$location->city}" : ($shipment->current_location ?? 'Operations Update'),
                    'latitude' => $location?->latitude,
                    'longitude' => $location?->longitude,
                    'description' => "Shipment status updated to {$newStatus}.",
                    'created_by' => $actor->id,
                ]);
            }

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_UPDATED',
                'Shipment',
                $shipment->id,
                "Updated shipment {$shipment->shipment_number}.",
                $oldValues,
                $shipment->only(array_keys($oldValues))
            );

            if (! $oldValues['is_delayed'] && $shipment->is_delayed) {
                $this->notificationService->notifyShipmentStakeholders(
                    $shipment,
                    'DELAY_ALERT',
                    "Delay Alert: {$shipment->shipment_number}",
                    $shipment->delay_reason ?? "Shipment {$shipment->shipment_number} is delayed.",
                    $actor->id
                );
            }

            return $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items']);
        });
    }

    /**
     * Delete a shipment and log the audit entry.
     */
    public function deleteShipment(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor) {
            $snapshot = $shipment->only(['id', 'shipment_number', 'customer_id', 'current_status']);
            $number = $shipment->shipment_number;
            $id = $shipment->id;

            $shipment->delete();

            $this->auditLogService->log(
                $actor,
                'SHIPMENT_DELETED',
                'Shipment',
                $id,
                "Deleted shipment {$number}.",
                $snapshot,
                null
            );
        });
    }

    public function generateShipmentNumber(): string
    {
        do {
            $candidate = 'CT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
        } while (Shipment::where('shipment_number', $candidate)->exists());

        return $candidate;
    }
}
