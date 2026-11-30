@extends('layouts.app')

@section('title', __('ui.shipments.timeline_title', ['number' => $shipment->shipment_number]))
@section('header', __('ui.shipments.timeline_header', ['number' => $shipment->shipment_number]))

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-3">
            <span class="font-bold text-slate-900">{{ $shipment->origin->code }} &rarr; {{ $shipment->destination->code }}</span>
            <x-status-badge :value="$shipment->current_status" type="status" />
        </div>
        <p class="text-sm text-slate-600 mt-1">
            {{ __('ui.shipments.current_valid_location') }}: <strong>{{ $shipment->current_location ?: __('ui.common.pending') }}</strong>
        </p>
    </div>
    <div class="flex gap-2 text-xs font-semibold">
        <a href="{{ route('shipments.show', $shipment) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-700">{{ __('ui.shipments.shipment_detail') }}</a>
        <a href="{{ route('shipments.map', $shipment) }}" class="px-3 py-2 rounded-lg bg-blue-600 text-white">{{ __('ui.shipments.route_map') }}</a>
    </div>
</div>

@if (auth()->user()->hasRole('admin', 'operator') && ! $shipment->isTerminal())
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">{{ __('ui.shipments.append_event') }}</h3>
        <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @csrf
            <select name="status" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($allowedNextStatuses as $nextStatus)
                    <option value="{{ $nextStatus }}">{{ $nextStatus }}</option>
                @endforeach
            </select>
            <input type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="location_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">{{ __('ui.shipments.select_hub') }}</option>
                @foreach ($locations as $loc)
                    <option value="{{ $loc->id }}">{{ $loc->code }} - {{ $loc->name }}</option>
                @endforeach
            </select>
            <input type="text" name="location_name" placeholder="{{ __('ui.shipments.custom_location') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="number" step="0.000001" name="latitude" placeholder="{{ __('ui.shipments.lat_opt') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="number" step="0.000001" name="longitude" placeholder="{{ __('ui.shipments.lon_opt') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="description" required placeholder="{{ __('ui.shipments.event_desc_placeholder') }}" class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">{{ __('ui.shipments.record_event') }}</button>
        </form>
    </div>
@endif

<div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
    <h3 class="text-sm font-bold text-slate-900 mb-5">{{ __('ui.shipments.chronological_history') }}</h3>
    <ol class="relative border-l-2 border-slate-200 ml-3 space-y-6">
        @forelse ($shipment->trackingEvents as $event)
            @php $isException = $event->event_type === 'EXCEPTION'; @endphp
            <li class="ml-6">
                <span class="absolute -left-2.5 flex h-5 w-5 items-center justify-center rounded-full {{ $isException ? 'bg-rose-600' : 'bg-blue-600' }} ring-4 ring-white text-[10px] font-bold text-white">
                    {{ $isException ? '!' : '✓' }}
                </span>
                <div class="rounded-xl border {{ $isException ? 'border-rose-200 bg-rose-50/40' : 'border-slate-200 bg-slate-50/40' }} p-4 space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-status-badge :value="$event->status" type="status" />
                            <span class="text-xs font-bold {{ $isException ? 'text-rose-700' : 'text-slate-600' }}">{{ $event->event_type }}</span>
                        </div>
                        <span class="text-xs font-medium text-slate-500">{{ $event->occurred_at?->format('Y-m-d H:i:s') }}</span>
                    </div>
                    <div class="text-sm font-semibold text-slate-900">{{ $event->location_name }}</div>
                    <p class="text-sm text-slate-700">{{ $event->description }}</p>
                    <div class="text-xs text-slate-400">
                        {{ __('ui.shipments.coordinates') }}: {{ $event->latitude ?? '-' }}, {{ $event->longitude ?? '-' }} &bull;
                        {{ __('ui.shipments.recorded_by') }}: {{ $event->creator?->name ?? __('ui.common.system') }}
                    </div>
                </div>
            </li>
        @empty
            <li class="ml-6 text-sm text-slate-500">{{ __('ui.shipments.no_events') }}</li>
        @endforelse
    </ol>
</div>
@endsection
