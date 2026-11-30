@extends('layouts.app')

@section('title', __('ui.admin.users_title'))
@section('header', __('ui.admin.users_header'))

@section('content')
<!-- Configurable Delay Threshold Settings -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
    <h2 class="text-sm font-bold text-slate-900 mb-1">{{ __('ui.admin.threshold_title') }}</h2>
    <p class="text-xs text-slate-500 mb-4">{{ __('ui.admin.threshold_desc') }}</p>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end text-sm">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.admin.alert_threshold_h') }}</label>
            <input type="number" step="0.5" min="0" name="delay_threshold_hours" value="{{ $thresholds['threshold_hours'] }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.admin.low_max_h') }}</label>
            <input type="number" step="0.5" min="1" name="low_delay_max_hours" value="{{ $thresholds['low_max_hours'] }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">{{ __('ui.admin.medium_max_h') }}</label>
            <input type="number" step="0.5" min="2" name="medium_delay_max_hours" value="{{ $thresholds['medium_max_hours'] }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white font-semibold text-sm">
            {{ __('ui.admin.save_recalc') }}
        </button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Create User -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h2 class="text-sm font-bold text-slate-900 mb-4">{{ __('ui.admin.create_user') }}</h2>
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3 text-sm">
            @csrf
            <input type="text" name="name" required placeholder="{{ __('ui.auth.full_name') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="email" name="email" required placeholder="{{ __('ui.auth.email') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <select name="role" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                @foreach ($roles as $role)
                    <option value="{{ $role }}">{{ strtoupper($role) }}</option>
                @endforeach
            </select>
            <input type="text" name="company_name" placeholder="{{ __('ui.auth.company') }} ({{ __('ui.common.optional') }})" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="text" name="phone" placeholder="{{ __('ui.auth.phone') }} ({{ __('ui.common.optional') }})" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <input type="password" name="password" required placeholder="{{ __('ui.auth.password_min') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            <button type="submit" class="w-full py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold">{{ __('ui.admin.create_user') }}</button>
        </form>
    </div>

    <!-- Users List -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900">{{ __('ui.admin.system_users', ['total' => $users->total()]) }}</h2>
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('ui.admin.search_users_ph') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                <select name="role" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                    <option value="">{{ __('ui.admin.all_roles') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected(request('role') === $role)>{{ $role }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-700 text-white text-xs font-semibold">{{ __('ui.common.filter') }}</button>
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
                        <span>{{ __('ui.common.active') }}</span>
                    </label>
                    <button type="submit" class="px-2.5 py-1.5 rounded bg-blue-700 text-white font-semibold">{{ __('ui.common.save') }}</button>
                </form>
            @endforeach
        </div>
        <div class="p-3 bg-slate-50 border-t border-slate-200">{{ $users->links() }}</div>
    </div>
</div>
@endsection
