@extends('layouts.app')

@section('title', 'Shipments')
@section('header', auth()->user()->isCustomer() ? 'My Shipments' : 'Shipment Management')

@section('content')
<!-- Search & Multi-Criteria Filter Form -->
<form method="GET" action="{{ route('shipments.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Search (Number / Ref / Cargo)</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="CT-2026... or PO-..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">All Statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Carrier</label>
            <select name="carrier_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">All Carriers</option>
                @foreach ($carriers as $carrier)
                    <option value="{{ $carrier->id }}" @selected((string)($filters['carrier_id'] ?? '') === (string)$carrier->id)>{{ $carrier->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Delay Status</label>
            <select name="delayed" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">All</option>
                <option value="1" @selected(($filters['delayed'] ?? '') === '1')>Delayed Only</option>
                <option value="0" @selected(($filters['delayed'] ?? '') === '0')>On Time Only</option>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Origin</label>
            <select name="origin_location_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Any Origin</option>
                @foreach ($locations as $loc)
                    <option value="{{ $loc->id }}" @selected((string)($filters['origin_location_id'] ?? '') === (string)$loc->id)>{{ $loc->code }} - {{ $loc->city }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Destination</label>
            <select name="destination_location_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Any Destination</option>
                @foreach ($locations as $loc)
                    <option value="{{ $loc->id }}" @selected((string)($filters['destination_location_id'] ?? '') === (string)$loc->id)>{{ $loc->code }} - {{ $loc->city }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Departure From</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Arrival To</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Sort By</label>
            <div class="flex gap-2">
                <select name="sort_by" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    <option value="created_at" @selected(($filters['sort_by'] ?? '') === 'created_at')>Created</option>
                    <option value="expected_arrival" @selected(($filters['sort_by'] ?? '') === 'expected_arrival')>Expected Arrival</option>
                    <option value="delay_hours" @selected(($filters['sort_by'] ?? '') === 'delay_hours')>Delay Hours</option>
                    <option value="shipment_number" @selected(($filters['sort_by'] ?? '') === 'shipment_number')>Shipment #</option>
                </select>
                <select name="sort_dir" class="rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    <option value="desc" @selected(($filters['sort_dir'] ?? 'desc') === 'desc')>Desc</option>
                    <option value="asc" @selected(($filters['sort_dir'] ?? '') === 'asc')>Asc</option>
                </select>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
        <div class="text-xs text-slate-500">Showing {{ $shipments->total() }} total shipments</div>
        <div class="flex gap-2">
            <a href="{{ route('shipments.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold">Apply Filters</button>
        </div>
    </div>
</form>

<!-- Shipments Table -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Shipment</th>
                    <th class="px-4 py-3 text-left">Customer / Carrier</th>
                    <th class="px-4 py-3 text-left">Route</th>
                    <th class="px-4 py-3 text-left">Schedule / ETA</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-left">Delay / Exceptions</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($shipments as $shipment)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('shipments.show', $shipment) }}" class="font-bold text-blue-700 hover:underline">{{ $shipment->shipment_number }}</a>
                            <div class="text-xs text-slate-500">Ref: {{ $shipment->reference_number ?: '-' }}</div>
                            <div class="text-xs text-slate-400">{{ $shipment->cargo_type }} ({{ $shipment->weight }} kg)</div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-semibold text-slate-800">{{ $shipment->customer->name }}</div>
                            <div class="text-slate-500">{{ $shipment->carrier->name }} ({{ $shipment->carrier->code }})</div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div class="font-medium text-slate-800">{{ $shipment->origin->code }} &rarr; {{ $shipment->destination->code }}</div>
                            <div class="text-slate-500">{{ $shipment->origin->city }} to {{ $shipment->destination->city }}</div>
                            <div class="text-[11px] text-slate-400">Loc: {{ $shipment->current_location ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            <div>Exp: {{ $shipment->expected_arrival?->format('Y-m-d H:i') }}</div>
                            <div>ETA: {{ $shipment->estimated_arrival?->format('Y-m-d H:i') ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <x-status-badge :value="$shipment->current_status" type="status" />
                        </td>
                        <td class="px-4 py-3 text-xs space-y-1">
                            @if ($shipment->is_delayed)
                                <div><x-status-badge :value="$shipment->delay_severity . ' +' . $shipment->delay_hours . 'h'" type="delay" /></div>
                            @else
                                <div class="text-emerald-700 font-medium">On Time</div>
                            @endif
                            @if ($shipment->open_exceptions_count > 0)
                                <div class="text-rose-600 font-semibold">{{ $shipment->open_exceptions_count }} open exception(s)</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap text-xs space-x-2">
                            <a href="{{ route('shipments.show', $shipment) }}" class="text-blue-600 hover:underline font-semibold">Detail</a>
                            <a href="{{ route('shipments.timeline', $shipment) }}" class="text-indigo-600 hover:underline font-semibold">Timeline</a>
                            <a href="{{ route('shipments.map', $shipment) }}" class="text-emerald-600 hover:underline font-semibold">Map</a>
                            @if (auth()->user()->hasRole('admin', 'operator'))
                                <a href="{{ route('shipments.edit', $shipment) }}" class="text-slate-700 hover:underline font-semibold">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">No shipments matched your criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-slate-200 bg-slate-50">
        {{ $shipments->links() }}
    </div>
</div>
@endsection
