@extends('layouts.app')

@section('title', 'Users & Configuration')
@section('header', 'User Management & System Configuration')

@section('content')
<!-- Configurable Delay Threshold Settings -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
    <h2 class="text-sm font-bold text-slate-900 mb-1">Deterministic ETA &amp; Delay Threshold Configuration</h2>
    <p class="text-xs text-slate-500 mb-4">Adjusting these group parameters automatically recalculates delay status and severity across all shipments.</p>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end text-sm">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Alert Threshold (Hours)</label>
            <input type="number" step="0.5" min="0" name="delay_threshold_hours" value="{{ $thresholds['threshold_hours'] }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">LOW Max Hours (0–X)</label>
            <input type="number" step="0.5" min="1" name="low_delay_max_hours" value="{{ $thresholds['low_max_hours'] }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">MEDIUM Max Hours (&gt;LOW–Y)</label>
            <input type="number" step="0.5" min="2" name="medium_delay_max_hours" value="{{ $thresholds['medium_max_hours'] }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm">
            Save &amp; Recalculate
        </button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Create User -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Create New User</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3 text-sm">
            @csrf
            <input type="text" name="name" required placeholder="Full Name" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="email" name="email" required placeholder="Email Address" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <select name="role" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach ($roles as $role)
                    <option value="{{ $role }}">{{ strtoupper($role) }}</option>
                @endforeach
            </select>
            <input type="text" name="company_name" placeholder="Company Name (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" name="phone" placeholder="Phone (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="password" name="password" required placeholder="Password (min. 8 chars)" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <button type="submit" class="w-full py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold">Create User</button>
        </form>
    </div>

    <!-- Users List -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">System Users ({{ $users->total() }})</h2>
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name/email..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                <select name="role" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                    <option value="">All Roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected(request('role') === $role)>{{ $role }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">Filter</button>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach ($users as $u)
                <form method="POST" action="{{ route('admin.users.update', $u) }}" class="p-4 grid grid-cols-1 sm:grid-cols-6 gap-2 items-center text-xs">
                    @csrf
                    @method('PUT')
                    <input type="text" name="name" value="{{ $u->name }}" required class="sm:col-span-2 rounded border border-slate-300 px-2.5 py-1.5 font-semibold">
                    <div class="text-slate-600 truncate">{{ $u->email }}</div>
                    <select name="role" class="rounded border border-slate-300 px-2 py-1.5">
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected($u->role === $role)>{{ $role }}</option>
                        @endforeach
                    </select>
                    <label class="inline-flex items-center gap-1.5">
                        <input type="checkbox" name="is_active" value="1" @checked($u->is_active)>
                        <span>Active</span>
                    </label>
                    <button type="submit" class="px-2.5 py-1.5 rounded bg-slate-900 text-white font-semibold">Save</button>
                </form>
            @endforeach
        </div>
        <div class="p-3 bg-slate-50 border-t border-slate-200">{{ $users->links() }}</div>
    </div>
</div>
@endsection
