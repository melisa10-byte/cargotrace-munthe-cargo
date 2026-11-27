@extends('layouts.app')

@section('title', __('ui.exceptions.title'))
@section('header', __('ui.exceptions.header'))

@section('content')
<!-- Filter Bar -->
<form method="GET" action="{{ route('exceptions.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-wrap gap-3 items-end">
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.common.status') }}</label>
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="">{{ __('ui.common.all') }}</option>
            @foreach ($statuses as $st)
                <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ $st }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.exceptions.type') }}</label>
        <select name="exception_type" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="">{{ __('ui.exceptions.all_types') }}</option>
            @foreach ($exceptionTypes as $type)
                <option value="{{ $type }}" @selected(($filters['exception_type'] ?? '') === $type)>{{ $type }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.exceptions.severity') }}</label>
        <select name="severity" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="">{{ __('ui.common.all') }}</option>
            @foreach ($severities as $sev)
                <option value="{{ $sev }}" @selected(($filters['severity'] ?? '') === $sev)>{{ $sev }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-700 text-white text-sm font-semibold">{{ __('ui.common.filter') }}</button>
    <a href="{{ route('exceptions.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm text-slate-700">{{ __('ui.common.reset') }}</a>
</form>

@if (auth()->user()->hasRole('admin', 'operator') && $shipments->isNotEmpty())
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">{{ __('ui.exceptions.report_new') }}</h2>
        <form method="POST" action="{{ route('exceptions.store.index') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
            @csrf
            <select name="shipment_id" required class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="">{{ __('ui.exceptions.select_shipment') }}</option>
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
            <input type="text" name="title" required placeholder="{{ __('ui.exceptions.title_ph') }}" class="rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" name="description" required placeholder="{{ __('ui.exceptions.desc_ph') }}" class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2">
            <div>
                <label class="block text-[11px] text-slate-500">{{ __('ui.exceptions.revised_eta') }}</label>
                <input type="datetime-local" name="estimated_arrival" class="w-full rounded-lg border border-slate-300 px-3 py-1.5">
            </div>
            <div class="md:col-span-2 flex items-end justify-end">
                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold">{{ __('ui.shipments.report_btn') }}</button>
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
                        <a href="{{ route('shipments.show', $ex->shipment) }}" class="font-bold text-blue-700 hover:underline">{{ $ex->shipment->shipment_number }}</a>
                        <span class="text-xs font-semibold text-rose-700">{{ $ex->exception_type }}</span>
                        <x-status-badge :value="$ex->severity" type="delay" />
                        <x-status-badge :value="$ex->status" type="exception_status" />
                    </div>
                    <div class="text-sm font-semibold text-slate-900">{{ $ex->title }}</div>
                    <p class="text-xs text-slate-600">{{ $ex->description }}</p>
                    <div class="text-[11px] text-slate-400">
                        {{ __('ui.shipments.detected') }}: {{ $ex->detected_at?->format('Y-m-d H:i') }} ({{ $ex->reporter?->name ?? __('ui.common.system') }})
                        @if ($ex->resolved_at)
                            &bull; {{ __('ui.shipments.resolved') }}: {{ $ex->resolved_at->format('Y-m-d H:i') }} ({{ $ex->resolver?->name ?? '-' }})
                        @endif
                    </div>
                    @if ($ex->resolution_notes)
                        <div class="text-xs text-emerald-800 bg-emerald-50 border border-emerald-200 rounded px-2.5 py-1.5">
                            <strong>{{ __('ui.shipments.resolution') }}:</strong> {{ $ex->resolution_notes }}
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
                        <input type="text" name="resolution_notes" placeholder="{{ __('ui.shipments.resolution_notes_ph') }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-700 text-white font-semibold">{{ __('ui.common.update') }}</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="p-8 text-center text-sm text-slate-500">{{ __('ui.exceptions.none') }}</div>
        @endforelse
    </div>
    <div class="p-3 bg-slate-50 border-t border-slate-200">{{ $exceptions->links() }}</div>
</div>
@endsection
