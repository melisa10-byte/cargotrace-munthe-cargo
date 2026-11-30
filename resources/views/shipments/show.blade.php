@extends('layouts.app')

@section('title', $shipment->shipment_number)
@section('header', __('ui.shipments.detail_header', ['number' => $shipment->shipment_number]))

@section('content')
<!-- Top Action & Summary Header -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-3 flex-wrap">
            <h2 class="text-xl font-bold text-slate-900">{{ $shipment->shipment_number }}</h2>
            <x-status-badge :value="$shipment->current_status" type="status" />
            @if ($shipment->is_delayed)
                <x-status-badge :value="strtoupper(__('ui.dashboard.delayed')) . ': ' . $shipment->delay_severity . ' (+' . $shipment->delay_hours . 'h)'" type="delay" />
            @else
                <x-status-badge :value="__('ui.common.on_schedule')" type="delay" />
            @endif
        </div>
        <p class="mt-1 text-sm text-slate-600">
            {{ $shipment->origin->name }} ({{ $shipment->origin->code }}) &rarr; {{ $shipment->destination->name }} ({{ $shipment->destination->code }})
            &bull; {{ __('ui.shipments.current_location') }}: <strong>{{ $shipment->current_location ?: __('ui.common.pending') }}</strong>
        </p>
    </div>

    <div class="flex flex-wrap gap-2 text-xs font-semibold w-full sm:w-auto">
        <a href="{{ route('shipments.timeline', $shipment) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">{{ __('ui.shipments.timeline_view') }}</a>
        <a href="{{ route('shipments.map', $shipment) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">{{ __('ui.shipments.full_map_view') }}</a>
        @if (auth()->user()->hasRole('admin', 'operator'))
            <a href="{{ route('shipments.edit', $shipment) }}" class="px-3 py-2 rounded-lg bg-blue-700 text-white hover:bg-blue-800">{{ __('ui.shipments.edit_shipment') }}</a>
        @endif
    </div>
</div>

<!-- Info Grid & Deterministic ETA Box -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
        <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">{{ __('ui.shipments.specifications') }}</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 text-sm break-words">
            <div><span class="text-xs text-slate-500 block">{{ __('ui.shipments.reference_short') }}</span><strong>{{ $shipment->reference_number ?: '-' }}</strong></div>
            <div><span class="text-xs text-slate-500 block">{{ __('ui.shipments.customer') }}</span><strong>{{ $shipment->customer->name }}</strong></div>
            <div><span class="text-xs text-slate-500 block">{{ __('ui.shipments.carrier') }}</span><strong>{{ $shipment->carrier->name }} ({{ $shipment->carrier->service_type }})</strong></div>
            <div><span class="text-xs text-slate-500 block">{{ __('ui.shipments.cargo_type') }}</span><strong>{{ $shipment->cargo_type }}</strong></div>
            <div><span class="text-xs text-slate-500 block">{{ __('ui.shipments.weight_volume') }}</span><strong>{{ $shipment->weight }} kg / {{ $shipment->volume ?? '-' }} m&sup3;</strong></div>
            <div><span class="text-xs text-slate-500 block">{{ __('ui.shipments.expected_departure') }}</span><strong>{{ $shipment->expected_departure?->format('Y-m-d H:i') }}</strong></div>
            <div><span class="text-xs text-slate-500 block">{{ __('ui.shipments.expected_arrival') }}</span><strong>{{ $shipment->expected_arrival?->format('Y-m-d H:i') }}</strong></div>
            <div><span class="text-xs text-slate-500 block">{{ __('ui.shipments.estimated_arrival') }}</span><strong>{{ $shipment->estimated_arrival?->format('Y-m-d H:i') ?? '-' }}</strong></div>
            <div><span class="text-xs text-slate-500 block">{{ __('ui.shipments.actual_arrival') }}</span><strong>{{ $shipment->actual_arrival?->format('Y-m-d H:i') ?? __('ui.common.pending') }}</strong></div>
        </div>

        <!-- Deterministic ETA Explanation -->
        <div class="rounded-lg {{ $shipment->is_delayed ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200' }} border p-3.5 text-xs space-y-1">
            <div class="font-bold text-slate-900">{{ __('ui.shipments.eta_calc_title') }}</div>
            <p class="text-slate-700">{{ $etaAnalysis['delay_reason'] }}</p>
            <div class="text-slate-500">
                {{ __('ui.dashboard.alert_threshold') }} = {{ $etaAnalysis['thresholds']['threshold_hours'] }}h |
                LOW &le; {{ $etaAnalysis['thresholds']['low_max_hours'] }}h |
                MEDIUM &le; {{ $etaAnalysis['thresholds']['medium_max_hours'] }}h |
                HIGH &gt; {{ $etaAnalysis['thresholds']['medium_max_hours'] }}h
            </div>
        </div>

        <!-- Cargo Items -->
        <div>
            <h4 class="text-xs font-bold uppercase text-slate-500 mb-2">{{ __('ui.shipments.cargo_items', ['count' => $shipment->items->count()]) }}</h4>
            @if ($shipment->items->isEmpty())
                <p class="text-xs text-slate-500">{{ __('ui.shipments.no_items') }}</p>
            @else
                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-slate-500">
                            <tr>
                                <th class="px-3 py-2 text-left">{{ __('ui.shipments.item_col') }}</th>
                                <th class="px-3 py-2 text-left">{{ __('ui.shipments.sku') }}</th>
                                <th class="px-3 py-2 text-right">{{ __('ui.shipments.qty') }}</th>
                                <th class="px-3 py-2 text-right">{{ __('ui.shipments.weight_kg') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($shipment->items as $item)
                                <tr>
                                    <td class="px-3 py-2 font-medium text-slate-800">{{ $item->item_name }}</td>
                                    <td class="px-3 py-2 text-slate-500">{{ $item->sku ?: '-' }}</td>
                                    <td class="px-3 py-2 text-right">{{ $item->quantity }} {{ $item->unit }}</td>
                                    <td class="px-3 py-2 text-right">{{ $item->weight }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- Map + Weather Card -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-3 flex flex-col">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">{{ __('ui.shipments.route_map') }}</h3>
            <a href="{{ route('shipments.map', $shipment) }}" class="text-xs font-semibold text-blue-600 hover:underline">{{ __('ui.shipments.expand') }}</a>
        </div>
        <div id="shipment-detail-map" class="w-full h-64 rounded-lg border border-slate-200 z-0"></div>

        @if ($shipment->destination->latitude && $shipment->destination->longitude)
            <div class="pt-2 border-t border-slate-100 space-y-2">
                <button type="button"
                        onclick="CargoTrace.loadWeatherWidget(this, 'detail-weather-box', {{ $shipment->destination->latitude }}, {{ $shipment->destination->longitude }})"
                        class="w-full px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">
                    {{ __('ui.shipments.check_weather', ['city' => $shipment->destination->city]) }}
                </button>
                <div id="detail-weather-box"></div>
            </div>
        @endif
    </div>
</div>

<!-- Timeline & Exceptions -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Tracking Timeline -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">{{ __('ui.shipments.tracking_timeline') }}</h3>
            <span class="text-xs text-slate-500">{{ __('ui.shipments.events_count', ['count' => $shipment->trackingEvents->count()]) }}</span>
        </div>

        @if (auth()->user()->hasRole('admin', 'operator') && ! $shipment->isTerminal())
            <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="rounded-lg bg-slate-50 border border-slate-200 p-3.5 space-y-3">
                @csrf
                <div class="text-xs font-bold text-slate-700">{{ __('ui.shipments.add_tracking_event') }}</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <select name="status" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        @foreach ($allowedNextStatuses as $nextStatus)
                            <option value="{{ $nextStatus }}">{{ $nextStatus }}</option>
                        @endforeach
                    </select>
                    <input type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <select name="location_id" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        <option value="">{{ __('ui.shipments.select_hub') }}</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->code }} - {{ $loc->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="location_name" placeholder="{{ __('ui.shipments.custom_location') }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <input type="number" step="0.000001" name="latitude" placeholder="{{ __('ui.shipments.lat_opt') }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    <input type="number" step="0.000001" name="longitude" placeholder="{{ __('ui.shipments.lon_opt') }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                    <input type="datetime-local" name="estimated_arrival" title="{{ __('ui.shipments.updated_eta_opt') }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                </div>
                <input type="text" name="description" required placeholder="{{ __('ui.shipments.event_desc_placeholder') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">{{ __('ui.shipments.record_event') }}</button>
            </form>
        @elseif ($shipment->isTerminal())
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-2 text-xs text-emerald-800">
                {{ __('ui.shipments.terminal_locked') }}
            </div>
        @endif

        <ol class="relative border-l border-slate-200 ml-3 space-y-4">
            @foreach ($shipment->trackingEvents as $event)
                @php $isException = $event->event_type === 'EXCEPTION'; @endphp
                <li class="ml-5">
                    <span class="absolute -left-2 flex h-4 w-4 items-center justify-center rounded-full {{ $isException ? 'bg-rose-500' : 'bg-blue-600' }} ring-4 ring-white"></span>
                    <div class="rounded-lg border {{ $isException ? 'border-rose-200 bg-rose-50/50' : 'border-slate-200 bg-white' }} p-3 text-xs space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold {{ $isException ? 'text-rose-700' : 'text-slate-900' }}">
                                {{ $event->status }} &bull; {{ $event->event_type }}
                            </span>
                            <span class="text-slate-500">{{ $event->occurred_at?->format('Y-m-d H:i') }}</span>
                        </div>
                        <div class="font-medium text-slate-700">{{ $event->location_name }}</div>
                        <p class="text-slate-600">{{ $event->description }}</p>
                        <div class="text-[11px] text-slate-400">{{ __('ui.shipments.logged_by', ['name' => $event->creator?->name ?? __('ui.common.system')]) }}</div>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    <!-- Exceptions Panel -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">{{ __('ui.shipments.exceptions_resolution') }}</h3>
            <span class="text-xs text-slate-500">{{ __('ui.shipments.total_count', ['count' => $shipment->exceptions->count()]) }}</span>
        </div>

        @if (auth()->user()->hasRole('admin', 'operator'))
            <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="rounded-lg bg-rose-50/50 border border-rose-200 p-3.5 space-y-2.5">
                @csrf
                <div class="text-xs font-bold text-rose-800">{{ __('ui.shipments.report_exception') }}</div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <select name="exception_type" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        @foreach (\App\Models\ShipmentException::TYPES as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                    <select name="severity" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        @foreach (\App\Models\ShipmentException::SEVERITIES as $sev)
                            <option value="{{ $sev }}">{{ $sev }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="text" name="title" required placeholder="{{ __('ui.shipments.short_title') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                <textarea name="description" rows="2" required placeholder="{{ __('ui.shipments.detailed_desc') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs"></textarea>
                <div>
                    <label class="block text-[11px] text-slate-600 mb-0.5">{{ __('ui.shipments.updated_eta_opt') }}</label>
                    <input type="datetime-local" name="estimated_arrival" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                </div>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">{{ __('ui.shipments.report_btn') }}</button>
            </form>
        @endif

        <div class="space-y-3">
            @forelse ($shipment->exceptions as $ex)
                <div class="rounded-lg border border-slate-200 p-3.5 text-xs space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-900">{{ $ex->title }}</span>
                        <x-status-badge :value="$ex->status" type="exception_status" />
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-rose-700">{{ $ex->exception_type }}</span>
                        <x-status-badge :value="$ex->severity" type="delay" />
                    </div>
                    <p class="text-slate-600">{{ $ex->description }}</p>
                    <div class="text-[11px] text-slate-500">
                        {{ __('ui.shipments.detected') }}: {{ $ex->detected_at?->format('Y-m-d H:i') }}
                        @if ($ex->resolved_at)
                            | {{ __('ui.shipments.resolved') }}: {{ $ex->resolved_at->format('Y-m-d H:i') }} ({{ $ex->resolver?->name }})
                        @endif
                    </div>
                    @if ($ex->resolution_notes)
                        <div class="rounded bg-emerald-50 border border-emerald-200 p-2 text-emerald-900">
                            <strong>{{ __('ui.shipments.resolution') }}:</strong> {{ $ex->resolution_notes }}
                        </div>
                    @endif

                    @if (auth()->user()->hasRole('admin', 'operator') && $ex->status !== 'RESOLVED')
                        <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="pt-2 border-t border-slate-100 flex flex-col sm:flex-row gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                @if ($ex->status === 'OPEN')
                                    <option value="INVESTIGATING">INVESTIGATING</option>
                                @endif
                                <option value="RESOLVED">RESOLVED</option>
                            </select>
                            <input type="text" name="resolution_notes" placeholder="{{ __('ui.shipments.resolution_notes_ph') }}" class="flex-1 rounded border border-slate-300 px-2 py-1 text-xs">
                            <button type="submit" class="px-2.5 py-1 rounded bg-blue-700 text-white font-semibold">{{ __('ui.common.update') }}</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-500">{{ __('ui.shipments.no_shipment_exceptions') }}</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $mapPayload = [
        'origin' => [
            'name' => $shipment->origin->name . ', ' . $shipment->origin->city,
            'code' => $shipment->origin->code,
            'lat' => $shipment->origin->latitude,
            'lng' => $shipment->origin->longitude,
        ],
        'destination' => [
            'name' => $shipment->destination->name . ', ' . $shipment->destination->city,
            'code' => $shipment->destination->code,
            'lat' => $shipment->destination->latitude,
            'lng' => $shipment->destination->longitude,
        ],
        'events' => $shipment->trackingEvents->map(fn ($e) => [
            'status' => $e->status,
            'event_type' => $e->event_type,
            'location_name' => $e->location_name,
            'occurred_at' => $e->occurred_at?->format('Y-m-d H:i'),
            'description' => $e->description,
            'lat' => $e->latitude,
            'lng' => $e->longitude,
        ])->values()->all(),
    ];
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    CargoTrace.initShipmentMap('shipment-detail-map', @json($mapPayload));
});
</script>
@endpush
