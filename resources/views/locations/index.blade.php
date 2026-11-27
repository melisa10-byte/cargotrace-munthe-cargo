@extends('layouts.app')

@section('title', 'Location Management')
@section('header', 'Locations & Hubs Management')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Add Location + Geocoding API Lookup -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit space-y-4">
        <h2 class="text-sm font-bold text-slate-900">Add New Location</h2>

        <div class="rounded-lg bg-blue-50 border border-blue-200 p-3 space-y-2">
            <label class="block text-xs font-semibold text-blue-900">Auto-Lookup Coordinates (Nominatim Geocoding API)</label>
            <div class="flex gap-2">
                <input type="text" id="geocode-query" placeholder="e.g. Port of Tanjung Priok, Jakarta" class="flex-1 rounded-lg border border-blue-300 px-2.5 py-1.5 text-xs bg-white">
                <button type="button" onclick="CargoTrace.geocodeLookup('geocode-query', 'loc-lat', 'loc-lon', 'geocode-status')"
                        class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">
                    Lookup
                </button>
            </div>
            <div id="geocode-status" class="text-[11px]"></div>
        </div>

        <form method="POST" action="{{ route('locations.store') }}" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Location Name *</label>
                <input type="text" name="name" required placeholder="Port of Singapore" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Code *</label>
                    <input type="text" name="code" required placeholder="SGSIN" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Type *</label>
                    <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($locationTypes as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">City *</label>
                    <input type="text" name="city" required placeholder="Singapore" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Country *</label>
                    <input type="text" name="country" required placeholder="Singapore" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Latitude</label>
                    <input type="number" step="0.000001" id="loc-lat" name="latitude" placeholder="1.2644" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Longitude</label>
                    <input type="number" step="0.000001" id="loc-lon" name="longitude" placeholder="103.8220" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold">Create Location</button>
        </form>
    </div>

    <!-- Locations List -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">Registered Locations ({{ $locations->total() }})</h2>
            <form method="GET" action="{{ route('locations.index') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search code, city, country..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-700 text-white text-xs font-semibold">Search</button>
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
                        <button type="submit" class="px-2.5 py-1.5 rounded bg-blue-700 text-white font-semibold">Save</button>
                        <div class="sm:col-span-5 flex gap-2 items-center text-[11px] text-slate-500">
                            <span>Lat:</span>
                            <input type="number" step="0.000001" name="latitude" value="{{ $loc->latitude }}" class="w-28 rounded border border-slate-200 px-2 py-1">
                            <span>Lon:</span>
                            <input type="number" step="0.000001" name="longitude" value="{{ $loc->longitude }}" class="w-28 rounded border border-slate-200 px-2 py-1">
                        </div>
                    </form>
                    <div class="flex justify-end">
                        <form method="POST" action="{{ route('locations.destroy', $loc) }}" onsubmit="return confirm('Delete location {{ $loc->name }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[11px] text-rose-600 hover:underline font-semibold">Delete Location</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-sm text-slate-500">No locations found.</div>
            @endforelse
        </div>
        <div class="p-3 bg-slate-50 border-t border-slate-200">{{ $locations->links() }}</div>
    </div>
</div>
@endsection
