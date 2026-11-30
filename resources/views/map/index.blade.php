@extends('layouts.app')

@section('title', __('ui.shipments.world_map_title'))
@section('header', __('ui.shipments.world_map_header'))

@section('content')
<!-- Filter Bar -->
<form method="GET" action="{{ route('map.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-wrap gap-3 items-end justify-between">
    <div class="flex flex-wrap gap-3 items-end flex-1">
        <div class="min-w-[200px] flex-1">
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.shipments.search_label') }}</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="CT-2026... / PO-..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.common.status') }}</label>
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">{{ __('ui.shipments.all_statuses') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.shipments.delay_status') }}</label>
            <select name="delayed" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">{{ __('ui.common.all') }}</option>
                <option value="1" @selected(($filters['delayed'] ?? '') === '1')>{{ __('ui.shipments.delayed_only') }}</option>
                <option value="0" @selected(($filters['delayed'] ?? '') === '0')>{{ __('ui.shipments.on_time_only') }}</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold">{{ __('ui.common.filter') }}</button>
        <a href="{{ route('map.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm text-slate-700">{{ __('ui.common.reset') }}</a>
    </div>
    <button type="button" onclick="CargoTrace.resetWorldMapView()" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 border border-blue-200 text-xs font-semibold text-blue-800">
        {{ __('ui.shipments.show_all_world') }}
    </button>
</form>

<!-- Global Map Container -->
<div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-slate-600">{{ __('ui.shipments.world_map_subtitle') }}</p>
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-blue-600 inline-block"></span> {{ __('ui.dashboard.in_transit') }}</span>
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-amber-600 inline-block"></span> {{ __('ui.dashboard.delayed') }}</span>
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-red-600 inline-block"></span> {{ __('ui.shipments.legend_exception') }}</span>
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded-full bg-green-600 inline-block"></span> {{ __('ui.dashboard.delivered') }}</span>
        </div>
    </div>

    <div id="global-world-map" class="w-full h-[360px] sm:h-[520px] rounded-xl border border-slate-200 z-0"></div>
</div>

<!-- Shipments Directory for Quick Route Focus -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-sm font-bold text-slate-900">{{ __('ui.shipments.shipments_on_map', ['count' => count($mapShipments)]) }}</h2>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse ($shipments as $shipment)
            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-blue-50/40">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('shipments.show', $shipment) }}" class="font-bold text-sm text-blue-700 hover:underline">{{ $shipment->shipment_number }}</a>
                        <x-status-badge :value="$shipment->current_status" type="status" />
                        @if ($shipment->is_delayed)
                            <x-status-badge :value="$shipment->delay_severity . ' +' . $shipment->delay_hours . 'h'" type="delay" />
                        @else
                            <span class="text-xs font-medium text-emerald-700">{{ __('ui.common.on_time') }}</span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-600">
                        {{ $shipment->origin->code }} ({{ $shipment->origin->city }}) &rarr; {{ $shipment->destination->code }} ({{ $shipment->destination->city }})
                        &bull; {{ __('ui.shipments.current_location') }}: <strong>{{ $shipment->current_location ?: '-' }}</strong>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-semibold shrink-0">
                    <button type="button" onclick="CargoTrace.focusWorldShipment({{ $shipment->id }})" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white">
                        {{ __('ui.shipments.focus_route') }}
                    </button>
                    <a href="{{ route('shipments.show', $shipment) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">{{ __('ui.common.detail') }}</a>
                    <a href="{{ route('shipments.timeline', $shipment) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">{{ __('ui.shipments.timeline') }}</a>
                </div>
            </div>
        @empty
            <div class="p-6 text-center text-sm text-slate-500">{{ __('ui.shipments.none_matched') }}</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    CargoTrace.initWorldMap('global-world-map', @json($mapShipments));
});
</script>
@endpush
