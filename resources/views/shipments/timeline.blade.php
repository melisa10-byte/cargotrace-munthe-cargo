@extends('layouts.app')

@section('title', 'Timeline - ' . $shipment->shipment_number)
@section('header', 'Tracking Timeline: ' . $shipment->shipment_number)

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-3">
            <span class="font-bold text-slate-900">{{ $shipment->origin->code }} &rarr; {{ $shipment->destination->code }}</span>
            <x-status-badge :value="$shipment->current_status" type="status" />
        </div>
        <p class="text-sm text-slate-600 mt-1">
            Current Valid Location: <strong>{{ $shipment->current_location ?: 'Pending' }}</strong>
        </p>
    </div>
    <div class="flex gap-2 text-xs font-semibold">
        <a href="{{ route('shipments.show', $shipment) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-700">Shipment Detail</a>
        <a href="{{ route('shipments.map', $shipment) }}" class="px-3 py-2 rounded-lg bg-blue-600 text-white">Route Map</a>
    </div>
</div>

@if (auth()->user()->hasRole('admin', 'operator') && ! $shipment->isTerminal())
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Append New Tracking Event</h3>
        <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @csrf
            <select name="status" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($allowedNextStatuses as $nextStatus)
                    <option value="{{ $nextStatus }}">{{ $nextStatus }}</option>
                @endforeach
            </select>
            <input type="datetime-local" name="occurred_at" value="{{ now()->format('Y-m-d\TH:i') }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="location_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Select Hub/Port (or enter below)</option>
                @foreach ($locations as $loc)
                    <option value="{{ $loc->id }}">{{ $loc->code }} - {{ $loc->name }}</option>
                @endforeach
            </select>
            <input type="text" name="location_name" placeholder="Custom location name" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="number" step="0.000001" name="latitude" placeholder="Latitude (optional)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="number" step="0.000001" name="longitude" placeholder="Longitude (optional)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="description" required placeholder="Event description" class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">Add Tracking Event</button>
        </form>
    </div>
@endif

<div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
    <h3 class="text-sm font-bold text-slate-900 mb-5">Chronological Event History</h3>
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
                        Coordinates: {{ $event->latitude ?? '-' }}, {{ $event->longitude ?? '-' }} &bull;
                        Recorded by: {{ $event->creator?->name ?? 'System' }}
                    </div>
                </div>
            </li>
        @empty
            <li class="ml-6 text-sm text-slate-500">No tracking events recorded yet.</li>
        @endforelse
    </ol>
</div>
@endsection
