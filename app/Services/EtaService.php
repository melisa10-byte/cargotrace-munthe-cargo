<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\SystemSetting;
use Carbon\Carbon;

class EtaService
{
    /**
     * Resolve delay thresholds from database settings with config fallback.
     *
     * @return array{threshold_hours: float, low_max_hours: float, medium_max_hours: float}
     */
    public function getThresholds(): array
    {
        return [
            'threshold_hours' => (float) SystemSetting::getValue(
                'delay_threshold_hours',
                config('cargotrace.delay.threshold_hours', 0)
            ),
            'low_max_hours' => (float) SystemSetting::getValue(
                'low_delay_max_hours',
                config('cargotrace.delay.low_max_hours', 6)
            ),
            'medium_max_hours' => (float) SystemSetting::getValue(
                'medium_delay_max_hours',
                config('cargotrace.delay.medium_max_hours', 24)
            ),
        ];
    }

    /**
     * Evaluate deterministic delay state by comparing estimated_arrival against expected_arrival.
     *
     * Rules:
     * - If estimated_arrival <= expected_arrival: not delayed (NONE, 0 hours)
     * - If estimated_arrival > expected_arrival:
     *   - 0 to low_max_hours (default 6h): LOW
     *   - >low_max_hours to medium_max_hours (default 24h): MEDIUM
     *   - >medium_max_hours: HIGH
     * - is_delayed is true when delay_hours > configurable threshold_hours.
     *
     * @return array{is_delayed: bool, delay_hours: float, delay_severity: string, delay_reason: string, thresholds: array}
     */
    public function evaluate(?Carbon $expectedArrival, ?Carbon $estimatedArrival): array
    {
        $thresholds = $this->getThresholds();

        $isId = app()->getLocale() === 'id';

        if (! $expectedArrival || ! $estimatedArrival) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0.0,
                'delay_severity' => 'NONE',
                'delay_reason' => $isId
                    ? 'Estimasi tiba sesuai dengan jadwal yang diharapkan (tidak ada keterlambatan).'
                    : 'Estimated arrival matches expected schedule (no delay detected).',
                'thresholds' => $thresholds,
            ];
        }

        if ($estimatedArrival->lessThanOrEqualTo($expectedArrival)) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0.0,
                'delay_severity' => 'NONE',
                'delay_reason' => $isId
                    ? sprintf(
                        'Tepat waktu: Estimasi tiba (%s) sama atau lebih awal dari jadwal tiba (%s).',
                        $estimatedArrival->toDateTimeString(),
                        $expectedArrival->toDateTimeString()
                    )
                    : sprintf(
                        'On schedule: Estimated arrival (%s) is on or before expected arrival (%s).',
                        $estimatedArrival->toDateTimeString(),
                        $expectedArrival->toDateTimeString()
                    ),
                'thresholds' => $thresholds,
            ];
        }

        $delayHours = round($expectedArrival->diffInSeconds($estimatedArrival) / 3600, 2);

        $severity = match (true) {
            $delayHours <= $thresholds['low_max_hours'] => 'LOW',
            $delayHours <= $thresholds['medium_max_hours'] => 'MEDIUM',
            default => 'HIGH',
        };

        $isDelayed = $delayHours > $thresholds['threshold_hours'];

        $reason = $isId
            ? sprintf(
                'ETA (%s) melewati jadwal tiba (%s) sebesar %.2f jam. Tingkat keparahan: %s (ambang batas: %.2f jam; aturan: 0-%.0fj=LOW, >%.0f-%.0fj=MEDIUM, >%.0fj=HIGH).',
                $estimatedArrival->toDateTimeString(),
                $expectedArrival->toDateTimeString(),
                $delayHours,
                $severity,
                $thresholds['threshold_hours'],
                $thresholds['low_max_hours'],
                $thresholds['low_max_hours'],
                $thresholds['medium_max_hours'],
                $thresholds['medium_max_hours']
            )
            : sprintf(
                'ETA (%s) exceeds expected arrival (%s) by %.2f hours. Severity: %s (configurable alert threshold: %.2f hours; rules: 0-%.0fh=LOW, >%.0f-%.0fh=MEDIUM, >%.0fh=HIGH).',
                $estimatedArrival->toDateTimeString(),
                $expectedArrival->toDateTimeString(),
                $delayHours,
                $severity,
                $thresholds['threshold_hours'],
                $thresholds['low_max_hours'],
                $thresholds['low_max_hours'],
                $thresholds['medium_max_hours'],
                $thresholds['medium_max_hours']
            );

        return [
            'is_delayed' => $isDelayed,
            'delay_hours' => $delayHours,
            'delay_severity' => $isDelayed ? $severity : 'NONE',
            'delay_reason' => $reason,
            'thresholds' => $thresholds,
        ];
    }

    /**
     * Apply deterministic ETA evaluation to a Shipment model without persisting yet.
     */
    public function applyToShipment(Shipment $shipment): Shipment
    {
        $estimated = $shipment->estimated_arrival ?? $shipment->expected_arrival;
        $result = $this->evaluate($shipment->expected_arrival, $estimated);

        $shipment->estimated_arrival = $estimated;
        $shipment->is_delayed = $result['is_delayed'];
        $shipment->delay_hours = $result['delay_hours'];
        $shipment->delay_severity = $result['delay_severity'];
        $shipment->delay_reason = $result['delay_reason'];

        return $shipment;
    }

    /**
     * Recalculate and persist delay attributes for all active shipments (e.g., after threshold update).
     */
    public function recalculateAll(): int
    {
        $count = 0;
        Shipment::query()->chunkById(100, function ($shipments) use (&$count) {
            foreach ($shipments as $shipment) {
                $this->applyToShipment($shipment);
                $shipment->save();
                $count++;
            }
        });

        return $count;
    }

    /**
     * Return structured ETA explanation for API & UI transparency.
     */
    public function explain(Shipment $shipment): array
    {
        $estimated = $shipment->estimated_arrival ?? $shipment->expected_arrival;
        $evaluation = $this->evaluate($shipment->expected_arrival, $estimated);

        return [
            'expected_arrival' => $shipment->expected_arrival?->toIso8601String(),
            'estimated_arrival' => $estimated?->toIso8601String(),
            'actual_arrival' => $shipment->actual_arrival?->toIso8601String(),
            'is_delayed' => $shipment->is_delayed,
            'delay_hours' => $shipment->delay_hours,
            'delay_severity' => $shipment->delay_severity,
            'delay_reason' => $evaluation['delay_reason'],
            'thresholds' => $evaluation['thresholds'],
        ];
    }
}
