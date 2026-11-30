@extends('layouts.app')

@section('title', __('ui.dashboard.title'))
@section('header', __('ui.dashboard.header'))

@section('content')
@php $summary = $metrics['summary']; @endphp

<!-- KPI Cards -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-3.5 sm:p-4 shadow-sm">
        <div class="text-[11px] sm:text-xs font-semibold uppercase text-slate-500">{{ __('ui.dashboard.total_shipments') }}</div>
        <div class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-bold text-slate-900">{{ $summary['total_shipments'] }}</div>
        <div class="mt-1 text-[11px] sm:text-xs text-slate-500">{{ __('ui.dashboard.live_count') }}</div>
    </div>
    <div class="bg-white rounded-xl border border-blue-100 p-3.5 sm:p-4 shadow-sm">
        <div class="text-[11px] sm:text-xs font-semibold uppercase text-blue-600">{{ __('ui.dashboard.in_transit') }}</div>
        <div class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-bold text-blue-700">{{ $summary['in_transit'] }}</div>
        <div class="mt-1 text-[11px] sm:text-xs text-slate-500">{{ __('ui.dashboard.active_on_route') }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3.5 sm:p-4 shadow-sm">
        <div class="text-[11px] sm:text-xs font-semibold uppercase text-emerald-600">{{ __('ui.dashboard.delivered') }}</div>
        <div class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-bold text-emerald-700">{{ $summary['delivered'] }}</div>
        <div class="mt-1 text-[11px] sm:text-xs text-slate-500">{{ __('ui.dashboard.completed_lifecycle') }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3.5 sm:p-4 shadow-sm">
        <div class="text-[11px] sm:text-xs font-semibold uppercase text-amber-600">{{ __('ui.dashboard.delayed') }}</div>
        <div class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-bold text-amber-700">{{ $summary['delayed'] }}</div>
        <div class="mt-1 text-[11px] sm:text-xs text-slate-500">{{ __('ui.dashboard.delay_rate') }}: <strong>{{ $summary['delay_rate'] }}%</strong></div>
    </div>
    <div class="col-span-2 sm:col-span-1 bg-white rounded-xl border border-slate-200 p-3.5 sm:p-4 shadow-sm">
        <div class="text-[11px] sm:text-xs font-semibold uppercase text-rose-600">{{ __('ui.dashboard.open_exceptions') }}</div>
        <div class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-bold text-rose-700">{{ $summary['open_exceptions'] }}</div>
        <div class="mt-1 text-[11px] sm:text-xs text-slate-500">{{ __('ui.dashboard.exception_rate') }}: <strong>{{ $summary['exception_rate'] }}%</strong></div>
    </div>
</div>

<!-- Active Delay Threshold Policy Banner -->
<div class="bg-blue-900 text-blue-100 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3 text-xs sm:text-sm shadow-sm">
    <div>
        <span class="font-semibold text-white">{{ __('ui.dashboard.active_delay_rule') }}</span>
        {{ __('ui.dashboard.alert_threshold') }} &gt; <strong>{{ $thresholds['threshold_hours'] }}h</strong> |
        LOW: &le; {{ $thresholds['low_max_hours'] }}h |
        MEDIUM: &gt;{{ $thresholds['low_max_hours'] }}–{{ $thresholds['medium_max_hours'] }}h |
        HIGH: &gt;{{ $thresholds['medium_max_hours'] }}h
    </div>
    @if (auth()->user()->isAdmin())
        <a href="{{ route('admin.users.index') }}" class="text-blue-200 hover:text-white font-semibold">{{ __('ui.dashboard.configure_thresholds') }} &rarr;</a>
    @endif
</div>

<!-- Charts Row -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-4">{{ __('ui.dashboard.by_status') }}</h2>
        <div class="h-64">
            <canvas id="statusChart"></canvas>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-4">{{ __('ui.dashboard.by_carrier') }}</h2>
        <div class="h-64">
            <canvas id="carrierChart"></canvas>
        </div>
    </div>
</div>

<!-- Recent Shipments & Open Exceptions -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ __('ui.dashboard.recent_shipments') }}</h2>
            <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">{{ __('ui.dashboard.view_all') }} &rarr;</a>
        </div>
        <!-- Mobile Cards -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse ($metrics['recent_shipments'] as $shipment)
                <a href="{{ route('shipments.show', $shipment) }}" class="block p-4 hover:bg-slate-50 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sm text-blue-700">{{ $shipment->shipment_number }}</span>
                        <x-status-badge :value="$shipment->current_status" type="status" />
                    </div>
                    <div class="text-xs text-slate-600">
                        {{ $shipment->origin->code }} &rarr; {{ $shipment->destination->code }} &bull; {{ $shipment->carrier->name }}
                    </div>
                    <div class="text-xs">
                        @if ($shipment->is_delayed)
                            <x-status-badge :value="$shipment->delay_severity . ' (' . $shipment->delay_hours . 'h)'" type="delay" />
                        @else
                            <span class="text-emerald-700 font-medium">{{ __('ui.common.on_time') }}</span>
                        @endif
                    </div>
                </a>
            @empty
                <div class="p-6 text-center text-sm text-slate-500">{{ __('ui.dashboard.no_shipments') }}</div>
            @endforelse
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5 text-left">{{ __('ui.dashboard.shipment_num') }}</th>
                        <th class="px-4 py-2.5 text-left">{{ __('ui.dashboard.route') }}</th>
                        <th class="px-4 py-2.5 text-left">{{ __('ui.common.status') }}</th>
                        <th class="px-4 py-2.5 text-left">{{ __('ui.dashboard.eta_delay') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($metrics['recent_shipments'] as $shipment)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-semibold text-blue-700">
                                <a href="{{ route('shipments.show', $shipment) }}" class="hover:underline">{{ $shipment->shipment_number }}</a>
                                <div class="text-xs font-normal text-slate-500">{{ $shipment->carrier->name }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">
                                {{ $shipment->origin->code }} &rarr; {{ $shipment->destination->code }}
                                <div class="text-slate-400">{{ $shipment->origin->city }} &rarr; {{ $shipment->destination->city }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <x-status-badge :value="$shipment->current_status" type="status" />
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if ($shipment->is_delayed)
                                    <x-status-badge :value="$shipment->delay_severity . ' (' . $shipment->delay_hours . 'h)'" type="delay" />
                                @else
                                    <span class="text-emerald-700 font-medium">{{ __('ui.common.on_time') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-slate-500">{{ __('ui.dashboard.no_shipments') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">{{ __('ui.dashboard.recent_exceptions') }}</h2>
            <a href="{{ route('exceptions.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-700">{{ __('ui.dashboard.manage') }} &rarr;</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($metrics['recent_exceptions'] as $ex)
                <div class="p-4 text-sm space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <a href="{{ route('shipments.show', $ex->shipment) }}" class="font-semibold text-slate-900 hover:text-blue-700">
                            {{ $ex->shipment->shipment_number }}
                        </a>
                        <x-status-badge :value="$ex->status" type="exception_status" />
                    </div>
                    <div class="text-xs font-medium text-rose-700">{{ $ex->exception_type }} &bull; {{ $ex->severity }}</div>
                    <p class="text-xs text-slate-600 line-clamp-2">{{ $ex->title }}</p>
                </div>
            @empty
                <div class="p-6 text-center text-sm text-slate-500">{{ __('ui.dashboard.no_exceptions') }}</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const statusData = @json($metrics['shipments_by_status']);
    const carrierData = @json($metrics['shipments_by_carrier']);

    const statusCtx = document.getElementById('statusChart');
    if (statusCtx && typeof Chart !== 'undefined') {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: Object.keys(statusData),
                datasets: [{
                    data: Object.values(statusData),
                    backgroundColor: ['#64748b', '#6366f1', '#f59e0b', '#2563eb', '#10b981'],
                    borderWidth: 1,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    const carrierCtx = document.getElementById('carrierChart');
    if (carrierCtx && typeof Chart !== 'undefined') {
        new Chart(carrierCtx, {
            type: 'bar',
            data: {
                labels: carrierData.map(c => c.carrier),
                datasets: [{
                    label: @json(__('ui.nav.shipments')),
                    data: carrierData.map(c => c.count),
                    backgroundColor: '#2563eb',
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                },
                plugins: { legend: { display: false } }
            }
        });
    }
});
</script>
@endpush
