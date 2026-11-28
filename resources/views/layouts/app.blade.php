<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="app-locale" content="{{ app()->getLocale() }}">
    <title>@yield('title', __('ui.dashboard.title')) - Munthe Cargo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js" crossorigin=""></script>
    <script src="https://unpkg.com/@maplibre/maplibre-gl-leaflet@0.0.20/leaflet-maplibre-gl.js" crossorigin=""></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/cargotrace.js') }}" defer></script>
</head>
<body class="bg-stone-50 text-slate-800 min-h-screen flex">
@php
    $currentUser = auth()->user();
    $unreadNotificationsCount = \App\Models\Notification::where('user_id', $currentUser->id)
        ->where('is_read', false)
        ->count();
    $activeLocale = app()->getLocale();
@endphp

<!-- Sidebar -->
<aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-gradient-to-b from-emerald-950 via-teal-900 to-emerald-950 text-teal-100 transform -translate-x-full lg:translate-x-0 lg:static lg:inset-0 transition-transform duration-200 flex flex-col shadow-xl">
    <div class="h-16 flex items-center justify-between px-5 border-b border-teal-800/80">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-bold text-lg text-white">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
            <span>Munthe Cargo</span>
        </a>
        <button type="button" onclick="document.getElementById('sidebar').classList.add('-translate-x-full')" class="lg:hidden text-teal-200 hover:text-white">&times;</button>
    </div>

    <div class="px-4 py-3 border-b border-teal-800/80 bg-emerald-950/60">
        <div class="text-xs font-semibold uppercase tracking-wider text-amber-300/90">{{ __('ui.nav.signed_in_as') }}</div>
        <div class="text-sm font-semibold text-white truncate">{{ $currentUser->name }}</div>
        <span class="inline-block mt-1 px-2 py-0.5 text-[11px] font-semibold rounded bg-teal-700/80 text-amber-200 uppercase border border-teal-600/50">
            {{ $currentUser->role }}
        </span>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-teal-600 text-white font-semibold shadow-sm' : 'text-teal-100 hover:bg-teal-800/70' }}">
            <span>{{ __('ui.nav.dashboard') }}</span>
        </a>

        <a href="{{ route('shipments.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('shipments.*') ? 'bg-teal-600 text-white font-semibold shadow-sm' : 'text-teal-100 hover:bg-teal-800/70' }}">
            <span>{{ $currentUser->isCustomer() ? __('ui.nav.my_shipments') : __('ui.nav.shipments') }}</span>
        </a>

        <a href="{{ route('map.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('map.index') ? 'bg-teal-600 text-white font-semibold shadow-sm' : 'text-teal-100 hover:bg-teal-800/70' }}">
            <span>{{ __('ui.nav.global_map') }}</span>
        </a>

        <a href="{{ route('exceptions.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('exceptions.*') ? 'bg-teal-600 text-white font-semibold shadow-sm' : 'text-teal-100 hover:bg-teal-800/70' }}">
            <span>{{ __('ui.nav.exceptions') }}</span>
        </a>

        <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-3 py-2 rounded-lg {{ request()->routeIs('notifications.*') ? 'bg-teal-600 text-white font-semibold shadow-sm' : 'text-teal-100 hover:bg-teal-800/70' }}">
            <span>{{ __('ui.nav.notifications') }}</span>
            @if ($unreadNotificationsCount > 0)
                <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-amber-500 text-slate-950">{{ $unreadNotificationsCount }}</span>
            @endif
        </a>

        @if ($currentUser->isAdmin())
            <div class="pt-4 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-teal-300/80">{{ __('ui.nav.administration') }}</div>
            <a href="{{ route('carriers.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('carriers.*') ? 'bg-teal-600 text-white font-semibold shadow-sm' : 'text-teal-100 hover:bg-teal-800/70' }}">
                <span>{{ __('ui.nav.carriers') }}</span>
            </a>
            <a href="{{ route('locations.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('locations.*') ? 'bg-teal-600 text-white font-semibold shadow-sm' : 'text-teal-100 hover:bg-teal-800/70' }}">
                <span>{{ __('ui.nav.locations') }}</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-teal-600 text-white font-semibold shadow-sm' : 'text-teal-100 hover:bg-teal-800/70' }}">
                <span>{{ __('ui.nav.users_thresholds') }}</span>
            </a>
            <a href="{{ route('admin.audit-logs.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('admin.audit-logs.*') ? 'bg-teal-600 text-white font-semibold shadow-sm' : 'text-teal-100 hover:bg-teal-800/70' }}">
                <span>{{ __('ui.nav.audit_logs') }}</span>
            </a>
        @endif
    </nav>

    <div class="p-3 border-t border-teal-800/80">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full px-3 py-2 rounded-lg text-sm font-medium text-teal-100 hover:bg-rose-600/20 hover:text-rose-200 text-left transition">
                {{ __('ui.nav.sign_out') }}
            </button>
        </form>
    </div>
</aside>

<!-- Main content -->
<div class="flex-1 flex flex-col min-w-0">
    <header class="h-16 bg-white border-b border-teal-100 flex items-center justify-between px-4 sm:px-6 sticky top-0 z-30">
        <div class="flex items-center gap-3">
            <button type="button" onclick="document.getElementById('sidebar').classList.remove('-translate-x-full')" class="lg:hidden p-2 rounded-lg border border-teal-200 text-teal-800">
                {{ __('ui.common.menu') }}
            </button>
            <h1 class="text-lg sm:text-xl font-bold text-emerald-950 truncate">@yield('header', __('ui.dashboard.title'))</h1>
        </div>
        <div class="flex items-center gap-3 text-sm">
            <!-- Bilingual Language Switcher (EN / ID) -->
            <div class="inline-flex rounded-lg border border-teal-200 bg-teal-50/70 p-0.5 text-xs font-semibold">
                <a href="{{ route('lang.switch', 'en') }}" class="px-2 py-1 rounded-md {{ $activeLocale === 'en' ? 'bg-teal-600 text-white shadow-sm' : 'text-teal-900 hover:bg-teal-100' }}">EN</a>
                <a href="{{ route('lang.switch', 'id') }}" class="px-2 py-1 rounded-md {{ $activeLocale === 'id' ? 'bg-teal-600 text-white shadow-sm' : 'text-teal-900 hover:bg-teal-100' }}">ID</a>
            </div>

            @if ($currentUser->hasRole('admin', 'operator'))
                <a href="{{ route('shipments.create') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold text-xs sm:text-sm shadow-sm">
                    {{ __('ui.nav.new_shipment') }}
                </a>
            @endif
            <a href="{{ route('notifications.index') }}" class="text-teal-800 hover:text-emerald-950 font-medium text-xs sm:text-sm">
                {{ __('ui.nav.alerts') }} ({{ $unreadNotificationsCount }})
            </a>
        </div>
    </header>

    <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto space-y-6">
        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex justify-between items-center">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

@stack('scripts')
</body>
</html>
