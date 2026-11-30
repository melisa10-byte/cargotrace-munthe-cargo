@extends('layouts.app')

@section('title', __('ui.admin.audit_title'))
@section('header', __('ui.admin.audit_header'))

@section('content')
<form method="GET" action="{{ route('admin.audit-logs.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-wrap gap-3 items-end">
    <div class="w-full sm:w-auto">
        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.common.search') }}</label>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('ui.admin.audit_search_ph') }}" class="w-full sm:w-auto rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
    </div>
    <div class="w-full sm:w-auto">
        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.admin.action') }}</label>
        <select name="action" class="w-full sm:w-auto rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="">{{ __('ui.admin.all_actions') }}</option>
            @foreach ($actions as $act)
                <option value="{{ $act }}" @selected(request('action') === $act)>{{ $act }}</option>
            @endforeach
        </select>
    </div>
    <div class="w-full sm:w-auto">
        <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.admin.entity') }}</label>
        <select name="entity_type" class="w-full sm:w-auto rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="">{{ __('ui.admin.all_entities') }}</option>
            @foreach ($entityTypes as $et)
                <option value="{{ $et }}" @selected(request('entity_type') === $et)>{{ $et }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold">{{ __('ui.common.filter') }}</button>
    <a href="{{ route('admin.audit-logs.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm text-slate-700">{{ __('ui.common.reset') }}</a>
</form>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <!-- Mobile Cards -->
    <div class="md:hidden divide-y divide-slate-100">
        @forelse ($logs as $log)
            <div class="p-4 space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-800 font-semibold">{{ $log->action }}</span>
                    <span class="text-slate-400">{{ $log->created_at?->format('Y-m-d H:i') }}</span>
                </div>
                <div class="font-semibold text-slate-800">{{ $log->actor?->name ?? __('ui.common.system') }} &bull; {{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}</div>
                <p class="text-slate-600">{{ $log->description }}</p>
            </div>
        @empty
            <div class="p-6 text-center text-sm text-slate-500">{{ __('ui.admin.no_logs') }}</div>
        @endforelse
    </div>

    <!-- Desktop Table -->
    <div class="hidden md:block overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">{{ __('ui.admin.timestamp') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.admin.actor') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.admin.action') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.admin.entity') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.admin.description') }}</th>
                    <th class="px-4 py-3 text-left">{{ __('ui.admin.ip') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $log->actor?->name ?? __('ui.common.system') }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-semibold text-slate-700">{{ $log->action }}</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $log->description }}</td>
                        <td class="px-4 py-3 text-slate-400">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">{{ __('ui.admin.no_logs') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3 bg-slate-50 border-t border-slate-200">{{ $logs->links() }}</div>
</div>
@endsection
