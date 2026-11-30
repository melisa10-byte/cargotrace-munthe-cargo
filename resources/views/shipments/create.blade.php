@extends('layouts.app')

@section('title', __('ui.shipments.create_title'))
@section('header', __('ui.shipments.create_header'))

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm">
    <form method="POST" action="{{ route('shipments.store') }}" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.shipment_number_auto') }}</label>
                <input type="text" name="shipment_number" value="{{ old('shipment_number') }}" placeholder="e.g. CT-20261127-A1B2"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.reference_number') }}</label>
                <input type="text" name="reference_number" value="{{ old('reference_number') }}" placeholder="PO-99401"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.customer') }} *</label>
                <select name="customer_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">{{ __('ui.shipments.select_customer') }}</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                            {{ $customer->name }} ({{ $customer->company_name ?: $customer->email }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.carrier') }} *</label>
                <select name="carrier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">{{ __('ui.shipments.select_carrier') }}</option>
                    @foreach ($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected(old('carrier_id') == $carrier->id)>
                            {{ $carrier->name }} ({{ $carrier->service_type }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.origin_location') }} *</label>
                <select name="origin_location_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">{{ __('ui.shipments.select_origin') }}</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('origin_location_id') == $loc->id)>
                            {{ $loc->code }} - {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.destination_location') }} *</label>
                <select name="destination_location_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">{{ __('ui.shipments.select_destination') }}</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('destination_location_id') == $loc->id)>
                            {{ $loc->code }} - {{ $loc->name }} ({{ $loc->city }}, {{ $loc->country }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.cargo_type') }} *</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type') }}" required placeholder="Electronics / Perishables / Machinery"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.total_weight') }} *</label>
                <input type="number" step="0.01" min="0.01" name="weight" value="{{ old('weight') }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.total_volume') }}</label>
                <input type="number" step="0.01" min="0" name="volume" value="{{ old('volume') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.expected_departure') }} *</label>
                <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', now()->format('Y-m-d\TH:i')) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.expected_arrival') }} *</label>
                <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', now()->addDays(7)->format('Y-m-d\TH:i')) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.initial_eta') }}</label>
                <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.operational_notes') }}</label>
            <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
        </div>

        <!-- Shipment Items -->
        <div class="border-t border-slate-200 pt-4">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold text-slate-900">{{ __('ui.shipments.cargo_line_items') }}</h3>
                <button type="button" onclick="addShipmentItemRow()" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">
                    {{ __('ui.shipments.add_item') }}
                </button>
            </div>
            <div id="items-container" class="space-y-2">
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-2 item-row">
                    <input type="text" name="items[0][item_name]" placeholder="{{ __('ui.shipments.item_name') }}" class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <input type="text" name="items[0][sku]" placeholder="{{ __('ui.shipments.sku') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <input type="number" name="items[0][quantity]" value="1" min="1" placeholder="{{ __('ui.shipments.qty') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    <input type="number" step="0.01" name="items[0][weight]" placeholder="{{ __('ui.shipments.weight_kg') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-slate-200">
            <a href="{{ route('shipments.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700">{{ __('ui.common.cancel') }}</a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">{{ __('ui.shipments.create_btn') }}</button>
        </div>
    </form>
</div>

@php
    $itemPlaceholders = [
        'name' => __('ui.shipments.item_name'),
        'sku' => __('ui.shipments.sku'),
        'qty' => __('ui.shipments.qty'),
        'weight' => __('ui.shipments.weight_kg'),
    ];
@endphp
<script>
let itemIndex = 1;
const itemPh = @json($itemPlaceholders);
function addShipmentItemRow() {
    const container = document.getElementById('items-container');
    const row = document.createElement('div');
    row.className = 'grid grid-cols-1 sm:grid-cols-5 gap-2 item-row';
    row.innerHTML = `
        <input type="text" name="items[${itemIndex}][item_name]" placeholder="${itemPh.name}" class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        <input type="text" name="items[${itemIndex}][sku]" placeholder="${itemPh.sku}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        <input type="number" name="items[${itemIndex}][quantity]" value="1" min="1" placeholder="${itemPh.qty}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        <input type="number" step="0.01" name="items[${itemIndex}][weight]" placeholder="${itemPh.weight}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
    `;
    container.appendChild(row);
    itemIndex++;
}
</script>
@endsection
