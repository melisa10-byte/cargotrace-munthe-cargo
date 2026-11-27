@extends('layouts.app')

@section('title', 'Exception Management')
@section('header', 'Exception Management')

@section('content')
<!-- Filter Bar -->
<form method="GET" action="{{ route('exceptions.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-wrap gap-3 items-end">
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="">All</option>
            @foreach ($statuses as $st)
                <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $st }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Type</label>
        <select name="exception_type" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="">All Types</option>
            @foreach ($exceptionTypes as $type)
                <option value="{{ $type }}" @selected(($filters['exception_type'] ?? '') === $type)>{{ $type }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Severity</label>
        <select name="severity" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="">All</option>
            @foreach ($severities as $sev)
                <option value="{{ $sev }}" @selected(($filters['severity'] ?? '') === $sev)>{{ $sev }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-900 text-white text-sm font-semibold">Filter</button>
    <a href="{{ route('exceptions.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm text-slate-700">Reset</a>
</form>

@if (auth()->user()->hasRole('admin', 'operator') && $shipments->isNotEmpty())
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Report New Exception</h2>
        <form method="POST" action="{{ route('exceptions.store.index') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
            @csrf
            <select name="shipment_id" required class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Select Shipment...</option>
                @foreach ($shipments as $s)
                    <option value="{{ $s->id }}">{{ $s->shipment_number }} ({{ $s->current_status }})</option>
                @endforeach
            </select>
            <select name="exception_type" required class="rounded-lg border border-slate-300 px-3 py-2">
                @foreach ($exceptionTypes as $type)
                    <option value="{{ $type }}">{{ $type }}</option>
                @endforeach
            </select>
            <select name="severity" required class="rounded-lg border border-slate-300 px-3 py-2">
                @foreach ($severities as $sev)
                    <option value="{{ $sev }}">{{ $sev }}</option>
                @endforeach
            </select>
            <input type="text" name="title" required placeholder="Exception title" class="rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" name="description" required placeholder="Description & impact" class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2">
            <div>
                <label class="block text-[11px] text-slate-500">Revised ETA (optional)</label>
                <input type="datetime-local" name="estimated_arrival" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
            </div>
            <div class="md:col-span-2 flex items-end justify-end">
                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold">Report Exception</button>
            </div>
        </form>
    </div>
@endif

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="divide-y divide-slate-100">
        @forelse ($exceptions as $ex)
            <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('shipments.show', $ex->shipment) }}" class="font-bold text-sky-700 hover:underline">{{ $ex->shipment->shipment_number }}</a>
                        <span class="text-xs font-semibold text-rose-700">{{ $ex->exception_type }}</span>
                        <x-status-badge :value="$ex->severity" type="delay" />
                        <x-status-badge :value="$ex->status" type="exception_status" />
                    </div>
                    <div class="text-sm font-semibold text-slate-900">{{ $ex->title }}</div>
                    <p class="text-xs text-slate-600">{{ $ex->description }}</p>
                    <div class="text-[11px] text-slate-400">
                        Detected: {{ $ex->detected_at?->format('Y-m-d H:i') }} by {{ $ex->reporter?->name ?? 'System' }}
                        @if ($ex->resolved_at)
                            &bull; Resolved: {{ $ex->resolved_at->format('Y-m-d H:i') }} by {{ $ex->resolver?->name ?? '-' }}
                        @endif
                    </div>
                    @if ($ex->resolution_notes)
                        <div class="text-xs text-emerald-800 bg-emerald-50 border border-emerald-200 rounded px-2.5 py-1.5">
                            <strong>Resolution:</strong> {{ $ex->resolution_notes }}
                        </div>
                    @endif
                </div>

                @if (auth()->user()->hasRole('admin', 'operator') && $ex->status !== 'RESOLVED')
                    <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="flex flex-col sm:flex-row gap-2 shrink-0 text-xs">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                            @if ($ex->status === 'OPEN')
                                <option value="INVESTIGATING">INVESTIGATING</option>
                            @endif
                            <option value="RESOLVED">RESOLVED</option>
                        </select>
                        <input type="text" name="resolution_notes" placeholder="Resolution notes" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-semibold">Update</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="p-8 text-center text-sm text-slate-500">No exceptions found.</div>
        @endforelse
    </div>
    <div class="p-3 bg-slate-50 border-t border-slate-200">{{ $exceptions->links() }}</div>
</div>
@endsection
