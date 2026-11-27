@extends('layouts.app')

@section('title', 'Audit Logs')
@section('header', 'Security & Operational Audit Logs')

@section('content')
<form method="GET" action="{{ route('admin.audit-logs.index') }}" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-wrap gap-3 items-end">
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Search</label>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Description or action..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Action</label>
        <select name="action" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="">All Actions</option>
            @foreach ($actions as $act)
                <option value="{{ $act }}" @selected(request('action') === $act)>{{ $act }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Entity</label>
        <select name="entity_type" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="">All Entities</option>
            @foreach ($entityTypes as $et)
                <option value="{{ $et }}" @selected(request('entity_type') === $et)>{{ $et }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-900 text-white text-sm font-semibold">Filter</button>
    <a href="{{ route('admin.audit-logs.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm text-slate-700">Reset</a>
</form>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Timestamp</th>
                    <th class="px-4 py-3 text-left">Actor</th>
                    <th class="px-4 py-3 text-left">Action</th>
                    <th class="px-4 py-3 text-left">Entity</th>
                    <th class="px-4 py-3 text-left">Description</th>
                    <th class="px-4 py-3 text-left">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $log->actor?->name ?? 'System' }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-semibold text-slate-700">{{ $log->action }}</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $log->description }}</td>
                        <td class="px-4 py-3 text-slate-400">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-500">No audit records yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3 bg-slate-50 border-t border-slate-200">{{ $logs->links() }}</div>
</div>
@endsection
