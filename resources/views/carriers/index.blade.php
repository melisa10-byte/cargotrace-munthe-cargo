@extends('layouts.app')

@section('title', 'Carrier Management')
@section('header', 'Carrier Management')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Add Carrier Form -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Add New Carrier</h2>
        <form method="POST" action="{{ route('carriers.store') }}" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Carrier Name *</label>
                <input type="text" name="name" required placeholder="Maersk Line" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Code *</label>
                    <input type="text" name="code" required placeholder="MAEU" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Service Type *</label>
                    <select name="service_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($serviceTypes as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Contact Email</label>
                <input type="email" name="contact_email" placeholder="ops@carrier.com" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Contact Phone</label>
                <input type="text" name="contact_phone" placeholder="+65 6123 4567" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
                <span>Active Carrier</span>
            </label>
            <button type="submit" class="w-full py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold">Create Carrier</button>
        </form>
    </div>

    <!-- Carriers Table -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">Registered Carriers ({{ $carriers->total() }})</h2>
            <form method="GET" action="{{ route('carriers.index') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search carrier..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">Search</button>
            </form>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($carriers as $carrier)
                <div class="p-4 space-y-2">
                    <form method="POST" action="{{ route('carriers.update', $carrier) }}" class="grid grid-cols-1 sm:grid-cols-6 gap-2 items-center text-xs">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $carrier->name }}" required class="sm:col-span-2 rounded border border-slate-300 px-2.5 py-1.5 font-semibold">
                        <input type="text" name="code" value="{{ $carrier->code }}" required class="rounded border border-slate-300 px-2.5 py-1.5 uppercase">
                        <select name="service_type" class="rounded border border-slate-300 px-2 py-1.5">
                            @foreach ($serviceTypes as $type)
                                <option value="{{ $type }}" @selected($carrier->service_type === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        <label class="inline-flex items-center gap-1.5">
                            <input type="checkbox" name="is_active" value="1" @checked($carrier->is_active)>
                            <span>Active ({{ $carrier->shipments_count }})</span>
                        </label>
                        <div class="flex gap-1.5 justify-end">
                            <button type="submit" class="px-2.5 py-1.5 rounded bg-slate-900 text-white font-semibold">Save</button>
                        </div>
                    </form>
                    <div class="flex justify-between items-center text-[11px] text-slate-500">
                        <span>Email: {{ $carrier->contact_email ?: '-' }} | Phone: {{ $carrier->contact_phone ?: '-' }}</span>
                        <form method="POST" action="{{ route('carriers.destroy', $carrier) }}" onsubmit="return confirm('Delete carrier {{ $carrier->name }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:underline font-semibold">Delete</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-sm text-slate-500">No carriers found.</div>
            @endforelse
        </div>
        <div class="p-3 bg-slate-50 border-t border-slate-200">{{ $carriers->links() }}</div>
    </div>
</div>
@endsection
