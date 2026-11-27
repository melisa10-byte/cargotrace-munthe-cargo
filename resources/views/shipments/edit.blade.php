@extends('layouts.app')

@section('title', __('ui.shipments.edit_title', ['number' => $shipment->shipment_number]))
@section('header', __('ui.shipments.edit_header', ['number' => $shipment->shipment_number]))

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-6">
    <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.shipment_number') }}</label>
                <input type="text" value="{{ $shipment->shipment_number }}" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-600">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.reference_number') }}</label>
                <input type="text" name="reference_number" value="{{ old('reference_number', $shipment->reference_number) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.lifecycle_status') }}</label>
                <select name="current_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($allowedNextStatuses as $status)
                        <option value="{{ $status }}" @selected(old('current_status', $shipment->current_status) === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-[11px] text-slate-500">{{ __('ui.shipments.lifecycle_hint', ['status' => $shipment->current_status]) }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.customer') }} *</label>
                <select name="customer_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id', $shipment->customer_id) == $customer->id)>{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.carrier') }} *</label>
                <select name="carrier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected(old('carrier_id', $shipment->carrier_id) == $carrier->id)>{{ $carrier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.cargo_type') }} *</label>
                <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.origin') }} *</label>
                <select name="origin_location_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('origin_location_id', $shipment->origin_location_id) == $loc->id)>{{ $loc->code }} - {{ $loc->city }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.destination') }} *</label>
                <select name="destination_location_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('destination_location_id', $shipment->destination_location_id) == $loc->id)>{{ $loc->code }} - {{ $loc->city }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.weight_kg') }} *</label>
                <input type="number" step="0.01" name="weight" value="{{ old('weight', $shipment->weight) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.total_volume') }}</label>
                <input type="number" step="0.01" name="volume" value="{{ old('volume', $shipment->volume) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.expected_departure') }} *</label>
                <input type="datetime-local" name="expected_departure" value="{{ old('expected_departure', $shipment->expected_departure?->format('Y-m-d\TH:i')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.expected_arrival') }} *</label>
                <input type="datetime-local" name="expected_arrival" value="{{ old('expected_arrival', $shipment->expected_arrival?->format('Y-m-d\TH:i')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.shipments.estimated_arrival') }}</label>
                <input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival', $shipment->estimated_arrival?->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.common.notes') }}</label>
            <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes', $shipment->notes) }}</textarea>
        </div>

        <div class="flex items-center justify-between pt-4 border-t border-slate-200">
            <a href="{{ route('shipments.show', $shipment) }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700">{{ __('ui.shipments.back_to_detail') }}</a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">{{ __('ui.common.save_changes') }}</button>
        </div>
    </form>

    <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm(@json(__('ui.shipments.delete_confirm', ['number' => $shipment->shipment_number])));" class="pt-4 border-t border-slate-200 flex justify-end">
        @csrf
        @method('DELETE')
        <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">{{ __('ui.shipments.delete_shipment') }}</button>
    </form>
</div>
@endsection
