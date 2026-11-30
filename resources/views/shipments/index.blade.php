@extends('layouts.app')

@section('title', __('ui.shipments.title'))
@section('header', auth()->user()->isCustomer() ? __('ui.shipments.header_mine') : __('ui.shipments.header_all'))

@section('content')
<!-- Search & Multi-Criteria Filter Form -->
<form method="GET" action="{{ route('shipments.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.shipments.search_label') }}</label>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="CT-2026... / PO-..."
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.common.status') }}</label>
            <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">{{ __('ui.shipments.all_statuses') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.shipments.carrier') }}</label>
            <select name="carrier_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">{{ __('ui.shipments.all_carriers') }}</option>
                @foreach ($carriers as $carrier)
                    <option value="{{ $carrier->id }}" @selected((string)($filters['carrier_id'] ?? '') === (string)$carrier->id)>{{ $carrier->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.shipments.delay_status') }}</label>
            <select name="delayed" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">{{ __('ui.common.all') }}</option>
                <option value="1" @selected(($filters['delayed'] ?? '') === '1')>{{ __('ui.shipments.delayed_only') }}</option>
                <option value="0" @selected(($filters['delayed'] ?? '') === '0')>{{ __('ui.shipments.on_time_only') }}</option>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.shipments.origin') }}</label>
            <select name="origin_location_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">{{ __('ui.shipments.any_origin') }}</option>
                @foreach ($locations as $loc)
                    <option value="{{ $loc->id }}" @selected((string)($filters['origin_location_id'] ?? '') === (string)$loc->id)>{{ $loc->code }} - {{ $loc->city }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.shipments.destination') }}</label>
            <select name="destination_location_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">{{ __('ui.shipments.any_destination') }}</option>
                @foreach ($locations as $loc)
                    <option value="{{ $loc->id }}" @selected((string)($filters['destination_location_id'] ?? '') === (string)$loc->id)>{{ $loc->code }} - {{ $loc->city }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.shipments.departure_from') }}</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.shipments.arrival_to') }}</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.shipments.sort_by') }}</label>
            <div class="flex gap-2">
                <select name="sort_by" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                    <option value="created_at" @selected(($filters['sort_by'] ?? '') === 'created_at')>{{ __('ui.shipments.created') }}</option>
                    <option value="expected_arrival" @selected(($filters['sort_by'] ?? '') === 'expected_arrival')>{{ __('ui.shipments.expected_arrival') }}</option>
                    <option value="delay_hours" @selected(($filters['sort_by'] ?? '') === 'delay_hours')>{{ __('ui.shipments.delay_hours') }}</option>
                    <option value="shipment_number" @selected(($filters['sort_by'] ?? '') === 'shipment_number')>{{ __('ui.dashboard.shipment_num') }}</option>
                </select>
                <select name="sort_dir" class="rounded-lg border border-slate-300 px-2 py-2 text-sm">
                    <option value="desc" @selected(($filters['sort_dir'] ?? 'desc') === 'desc')>Desc</option>
                    <option value="asc" @selected(($filters['sort_dir'] ?? '') === 'asc')>Asc</option>
                </select>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
        <div class="text-xs text-slate-500">{{ __('ui.shipments.showing_total', ['total' => $shipments->total()]) }}</div>
        <div class="flex gap-2">
            <a href="{{ route('shipments.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('ui.common.reset') }}</a>
            <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold">{{ __('ui.common.apply_filters') }}</button>
        </div>
    </div>
</form>

<!-- Shipments List (Mobile Cards + Desktop Table) -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <!-- Mobile Card View -->
    <div class="md:hidden divide-y divide-slate-100">
        @forelse ($shipments as $shipment)
            <div class="p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <a href="{{ route('shipments.show', $shipment) }}" class="font-bold text-sm text-blue-700 hover:underline">{{ $shipment->shipment_number }}</a>
                        <div class="text-xs text-slate-500">{{ $shipment->cargo_type }} ({{ $shipment->weight }} kg)</div>
                    </div>
                    <x-status-badge :value="$shipment->current_status" type="status" />
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs text-slate-600 bg-slate-50 rounded-lg p-2.5">
                    <div>
                        <span class="text-[11px] text-slate-400 block">{{ __('ui.shipments.col_route') }}</span>
                        <span class="font-semibold text-slate-800">{{ $shipment->origin->code }} &rarr; {{ $shipment->destination->code }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">{{ __('ui.shipments.carrier') }}</span>
                        <span class="font-medium text-slate-800">{{ $shipment->carrier->name }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">ETA</span>
                        <span>{{ $shipment->estimated_arrival?->format('Y-m-d H:i') ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">{{ __('ui.shipments.delay_status') }}</span>
                        @if ($shipment->is_delayed)
                            <x-status-badge :value="$shipment->delay_severity . ' +' . $shipment->delay_hours . 'h'" type="delay" />
                        @else
                            <span class="text-emerald-700 font-medium">{{ __('ui.common.on_time') }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 text-xs font-semibold pt-1">
                    <a href="{{ route('shipments.show', $shipment) }}" class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700">{{ __('ui.common.detail') }}</a>
                    <a href="{{ route('shipments.timeline', $shipment) }}" class="px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700">{{ __('ui.shipments.timeline') }}</a>
                    <a href="{{ route('shipments.map', $shipment) }}" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700">{{ __('ui.shipments.map') }}</a>
                    @if (auth()->user()->hasRole('admin', 'operator'))
                        <a href="{{ route('shipments.edit', $shipment) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700">{{ __('ui.common.edit') }}</a>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-6 text-center text-sm text-slate-500">{{ __('ui.shipments.none_matched') }}</div>
        @endforelse
    </div>

    <!-- Desktop Table View -->
    <div class="hidden md:block overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">{{ __('ui.shipments.col_shipment') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.shipments.col_customer_carrier') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.shipments.col_route') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.shipments.col_schedule') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.common.status') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.shipments.col_delay_exceptions') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('ui.common.actions') }}</th>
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
                            <div class="text-slate-500">{{ $shipment->origin->city }} &rarr; {{ $shipment->destination->city }}</div>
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
                                <div class="text-emerald-700 font-medium">{{ __('ui.common.on_time') }}</div>
                            @endif
                            @if ($shipment->open_exceptions_count > 0)
                                <div class="text-rose-600 font-semibold">{{ __('ui.shipments.open_exception_count', ['count' => $shipment->open_exceptions_count]) }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap text-xs space-x-2">
                            <a href="{{ route('shipments.show', $shipment) }}" class="text-blue-600 hover:underline font-semibold">{{ __('ui.common.detail') }}</a>
                            <a href="{{ route('shipments.timeline', $shipment) }}" class="text-indigo-600 hover:underline font-semibold">{{ __('ui.shipments.timeline') }}</a>
                            <a href="{{ route('shipments.map', $shipment) }}" class="text-emerald-600 hover:underline font-semibold">{{ __('ui.shipments.map') }}</a>
                            @if (auth()->user()->hasRole('admin', 'operator'))
                                <a href="{{ route('shipments.edit', $shipment) }}" class="text-slate-700 hover:underline font-semibold">{{ __('ui.common.edit') }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">{{ __('ui.shipments.none_matched') }}</td>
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
