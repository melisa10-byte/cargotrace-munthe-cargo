<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Shipment Lifecycle Statuses & Valid Transitions
    |--------------------------------------------------------------------------
    | Defines the deterministic state machine for shipment lifecycle.
    | DELIVERED is a terminal status and cannot transition back.
    */
    'statuses' => [
        'CREATED',
        'BOOKED',
        'PICKED_UP',
        'IN_TRANSIT',
        'DELIVERED',
    ],

    'transitions' => [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['IN_TRANSIT', 'DELIVERED'], // Intermediate transit checkpoints allowed
        'DELIVERED' => [], // Terminal state
    ],

    /*
    |--------------------------------------------------------------------------
    | Deterministic ETA & Delay Thresholds (in hours)
    |--------------------------------------------------------------------------
    | Can be overridden dynamically via the system_settings database table
    | managed by Administrators.
    */
    'delay' => [
        'threshold_hours' => (float) env('CARGOTRACE_DELAY_THRESHOLD_HOURS', 0),
        'low_max_hours' => (float) env('CARGOTRACE_LOW_DELAY_MAX_HOURS', 6),
        'medium_max_hours' => (float) env('CARGOTRACE_MEDIUM_DELAY_MAX_HOURS', 24),
    ],

    /*
    |--------------------------------------------------------------------------
    | Exception Types, Severities & Statuses
    |--------------------------------------------------------------------------
    */
    'exception_types' => [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ],

    'exception_severities' => [
        'LOW',
        'MEDIUM',
        'HIGH',
        'CRITICAL',
    ],

    'exception_statuses' => [
        'OPEN',
        'INVESTIGATING',
        'RESOLVED',
    ],

    'exception_transitions' => [
        'OPEN' => ['INVESTIGATING', 'RESOLVED'],
        'INVESTIGATING' => ['RESOLVED'],
        'RESOLVED' => [],
    ],
];
