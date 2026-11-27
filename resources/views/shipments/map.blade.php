@extends('layouts.app')

@section('title', 'Peta Rute - ' . $shipment->shipment_number)
@section('header', 'Peta Rute Pelacakan: ' . $shipment->shipment_number)

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div class="text-sm">
        <span class="font-bold text-slate-900">{{ $shipment->origin->name }} ({{ $shipment->origin->code }})</span>
        <span class="mx-2 text-slate-400">&rarr;</span>
        <span class="font-bold text-slate-900">{{ $shipment->destination->name }} ({{ $shipment->destination->code }})</span>
        <span class="ml-3"><x-status-badge :value="$shipment->current_status" type="status" /></span>
    </div>
    <div class="flex gap-2 text-xs font-semibold">
        <a href="{{ route('shipments.show', $shipment) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Detail Pengiriman</a>
        <a href="{{ route('shipments.timeline', $shipment) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">Linimasa</a>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-4">
    <!-- Legenda Peta -->
    <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600 bg-slate-50 border border-slate-200 rounded-lg px-3.5 py-2.5">
        <span class="font-semibold text-slate-800">Legenda Peta:</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-sky-600 text-white text-[10px] font-bold inline-flex items-center justify-center">A</span> Lokasi Asal</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-teal-700 text-white text-[10px] font-bold inline-flex items-center justify-center">1</span> Titik Pelacakan</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-red-600 text-white text-[10px] font-bold inline-flex items-center justify-center">!</span> Kendala / Exception</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-full bg-green-600 text-white text-[10px] font-bold inline-flex items-center justify-center">T</span> Lokasi Tujuan</span>
    </div>

    <div id="shipment-full-map" class="w-full h-[480px] rounded-xl border border-slate-200 z-0"></div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
        @if ($shipment->origin->latitude && $shipment->origin->longitude)
            <div>
                <button type="button"
                        onclick="CargoTrace.loadWeatherWidget(this, 'origin-weather', {{ $shipment->origin->latitude }}, {{ $shipment->origin->longitude }})"
                        class="mb-2 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">
                    Muat Cuaca Lokasi Asal ({{ $shipment->origin->city }})
                </button>
                <div id="origin-weather"></div>
            </div>
        @endif
        @if ($shipment->destination->latitude && $shipment->destination->longitude)
            <div>
                <button type="button"
                        onclick="CargoTrace.loadWeatherWidget(this, 'destination-weather', {{ $shipment->destination->latitude }}, {{ $shipment->destination->longitude }})"
                        class="mb-2 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">
                    Muat Cuaca Lokasi Tujuan ({{ $shipment->destination->city }})
                </button>
                <div id="destination-weather"></div>
            </div>
        @endif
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
    CargoTrace.initShipmentMap('shipment-full-map', @json($mapPayload));
});
</script>
@endpush
