<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Compute real-time database metrics scoped to the authenticated user's role.
     */
    public function getMetrics(User $user): array
    {
        $baseQuery = Shipment::query();
        if ($user->isCustomer()) {
            $baseQuery->where('customer_id', $user->id);
        }

        $totalShipments = (clone $baseQuery)->count();
        $inTransitCount = (clone $baseQuery)->where('current_status', Shipment::STATUS_IN_TRANSIT)->count();
        $deliveredCount = (clone $baseQuery)->where('current_status', Shipment::STATUS_DELIVERED)->count();
        $delayedCount = (clone $baseQuery)->where('is_delayed', true)->count();

        $exceptionQuery = ShipmentException::query()->whereIn('status', ['OPEN', 'INVESTIGATING']);
        if ($user->isCustomer()) {
            $exceptionQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }
        $openExceptionsCount = $exceptionQuery->count();

        $shipmentsWithExceptions = (clone $baseQuery)->whereHas('exceptions')->count();

        $delayRate = $totalShipments > 0 ? round(($delayedCount / $totalShipments) * 100, 1) : 0.0;
        $exceptionRate = $totalShipments > 0 ? round(($shipmentsWithExceptions / $totalShipments) * 100, 1) : 0.0;

        $statusCountsRaw = (clone $baseQuery)
            ->select('current_status', DB::raw('COUNT(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status')
            ->toArray();

        $shipmentsByStatus = [];
        foreach (Shipment::STATUSES as $status) {
            $shipmentsByStatus[$status] = (int) ($statusCountsRaw[$status] ?? 0);
        }

        $carrierQuery = Carrier::query()
            ->select('carriers.id', 'carriers.name')
            ->selectRaw('COUNT(shipments.id) as shipments_count')
            ->leftJoin('shipments', function ($join) use ($user) {
                $join->on('carriers.id', '=', 'shipments.carrier_id');
                if ($user->isCustomer()) {
                    $join->where('shipments.customer_id', '=', $user->id);
                }
            })
            ->groupBy('carriers.id', 'carriers.name')
            ->orderByDesc('shipments_count')
            ->get();

        $shipmentsByCarrier = $carrierQuery->map(fn ($row) => [
            'carrier' => $row->name,
            'count' => (int) $row->shipments_count,
        ])->values()->toArray();

        $recentShipments = (clone $baseQuery)
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->latest()
            ->limit(6)
            ->get();

        $recentExceptionsQuery = ShipmentException::query()
            ->with(['shipment'])
            ->latest('detected_at');
        if ($user->isCustomer()) {
            $recentExceptionsQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }
        $recentExceptions = $recentExceptionsQuery->limit(5)->get();

        return [
            'summary' => [
                'total_shipments' => $totalShipments,
                'in_transit' => $inTransitCount,
                'delivered' => $deliveredCount,
                'delayed' => $delayedCount,
                'open_exceptions' => $openExceptionsCount,
                'delay_rate' => $delayRate,
                'exception_rate' => $exceptionRate,
            ],
            'shipments_by_status' => $shipmentsByStatus,
            'shipments_by_carrier' => $shipmentsByCarrier,
            'recent_shipments' => $recentShipments,
            'recent_exceptions' => $recentExceptions,
        ];
    }
}
