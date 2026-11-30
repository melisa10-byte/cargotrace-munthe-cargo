@props(['value', 'type' => 'status'])

@php
    $classes = match ($type) {
        'status' => match ($value) {
            'CREATED' => 'bg-slate-100 text-slate-700 border-slate-200',
            'BOOKED' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'PICKED_UP' => 'bg-amber-50 text-amber-700 border-amber-200',
            'IN_TRANSIT' => 'bg-blue-50 text-blue-700 border-blue-200',
            'DELIVERED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        },
        'delay' => match ($value) {
            'LOW' => 'bg-amber-50 text-amber-700 border-amber-200',
            'MEDIUM' => 'bg-orange-50 text-orange-700 border-orange-200',
            'HIGH', 'CRITICAL' => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        },
        'exception_status' => match ($value) {
            'OPEN' => 'bg-rose-50 text-rose-700 border-rose-200',
            'INVESTIGATING' => 'bg-amber-50 text-amber-700 border-amber-200',
            'RESOLVED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        },
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {$classes}"]) }}>
    {{ $value }}
</span>
