@extends('layouts.app')

@section('title', __('ui.locations.title'))
@section('header', __('ui.locations.header'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Add Location + Geocoding API Lookup -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit space-y-4">
        <h2 class="text-sm font-bold text-slate-900">{{ __('ui.locations.add_new') }}</h2>

        <div class="rounded-lg bg-teal-50 border border-teal-200 p-3 space-y-2">
            <label class="block text-xs font-semibold text-teal-900">{{ __('ui.locations.geocode_label') }}</label>
            <div class="flex gap-2">
                <input type="text" id="geocode-query" placeholder="{{ __('ui.locations.geocode_ph') }}" class="flex-1 rounded-lg border border-teal-300 px-2.5 py-1.5 text-xs bg-white">
                <button type="button" onclick="CargoTrace.geocodeLookup('geocode-query', 'loc-lat', 'loc-lon', 'geocode-status')"
                        class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">
                    {{ __('ui.locations.lookup_btn') }}
                </button>
            </div>
            <div id="geocode-status" class="text-[11px]"></div>
        </div>

        <form method="POST" action="{{ route('locations.store') }}" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.locations.name') }} *</label>
                <input type="text" name="name" required placeholder="Port of Singapore" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.locations.code') }} *</label>
                    <input type="text" name="code" required placeholder="SGSIN" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.locations.type') }} *</label>
                    <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($locationTypes as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.locations.city') }} *</label>
                    <input type="text" name="city" required placeholder="Singapore" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.locations.country') }} *</label>
                    <input type="text" name="country" required placeholder="Singapore" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.locations.latitude') }}</label>
                    <input type="number" step="0.000001" id="loc-lat" name="latitude" placeholder="1.2644" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.locations.longitude') }}</label>
                    <input type="number" step="0.000001" id="loc-lon" name="longitude" placeholder="103.8220" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold">{{ __('ui.locations.create_btn') }}</button>
        </form>
    </div>

    <!-- Locations List -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">{{ __('ui.locations.registered', ['total' => $locations->total()]) }}</h2>
            <form method="GET" action="{{ route('locations.index') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('ui.locations.search_ph') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-teal-700 text-white text-xs font-semibold">{{ __('ui.common.search') }}</button>
            </form>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($locations as $loc)
                <div class="p-4 space-y-2">
                    <form method="POST" action="{{ route('locations.update', $loc) }}" class="grid grid-cols-1 sm:grid-cols-7 gap-2 items-center text-xs">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $loc->name }}" required class="sm:col-span-2 rounded border border-slate-300 px-2 py-1.5 font-semibold">
                        <input type="text" name="code" value="{{ $loc->code }}" required class="rounded border border-slate-300 px-2 py-1.5 uppercase">
                        <input type="text" name="city" value="{{ $loc->city }}" required class="rounded border border-slate-300 px-2 py-1.5">
                        <input type="text" name="country" value="{{ $loc->country }}" required class="rounded border border-slate-300 px-2 py-1.5">
                        <select name="type" class="rounded border border-slate-300 px-2 py-1.5">
                            @foreach ($locationTypes as $type)
                                <option value="{{ $type }}" @selected($loc->type === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-2.5 py-1.5 rounded bg-teal-700 text-white font-semibold">{{ __('ui.common.save') }}</button>
                        <div class="sm:col-span-5 flex gap-2 items-center text-[11px] text-slate-500">
                            <span>Lat:</span>
                            <input type="number" step="0.000001" name="latitude" value="{{ $loc->latitude }}" class="w-28 rounded border border-slate-200 px-2 py-1">
                            <span>Lon:</span>
                            <input type="number" step="0.000001" name="longitude" value="{{ $loc->longitude }}" class="w-28 rounded border border-slate-200 px-2 py-1">
                        </div>
                    </form>
                    <div class="flex justify-end">
                        <form method="POST" action="{{ route('locations.destroy', $loc) }}" onsubmit="return confirm('{{ __('ui.common.delete') }} {{ $loc->name }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[11px] text-rose-600 hover:underline font-semibold">{{ __('ui.locations.delete_location') }}</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-sm text-slate-500">{{ __('ui.locations.none') }}</div>
            @endforelse
        </div>
        <div class="p-3 bg-slate-50 border-t border-slate-200">{{ $locations->links() }}</div>
    </div>
</div>
@endsection
