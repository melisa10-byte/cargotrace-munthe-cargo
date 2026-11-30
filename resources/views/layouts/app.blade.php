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
<body class="bg-blue-50/40 text-slate-800 min-h-screen flex overflow-x-hidden">
@php
    $currentUser = auth()->user();
    $unreadNotificationsCount = \App\Models\Notification::where('user_id', $currentUser->id)
        ->where('is_read', false)
        ->count();
    $activeLocale = app()->getLocale();
@endphp

<!-- Mobile Backdrop Overlay -->
<div id="sidebar-backdrop"
     onclick="toggleMobileMenu(false)"
     class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-[1px] hidden lg:hidden transition-opacity"></div>

<!-- Hamburger Navigation Drawer / Desktop Sidebar -->
<aside id="sidebar"
       aria-label="Main Navigation"
       class="fixed inset-y-0 left-0 z-50 w-72 sm:w-64 bg-blue-900 text-blue-100 transform -translate-x-full lg:translate-x-0 lg:static lg:inset-0 transition-transform duration-200 ease-out flex flex-col shadow-xl">
    <div class="h-16 flex items-center justify-between px-5 border-b border-blue-800 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-bold text-lg text-white">
            <span class="w-2.5 h-2.5 rounded-full bg-blue-300"></span>
            <span>Munthe Cargo</span>
        </a>
        <button type="button"
                onclick="toggleMobileMenu(false)"
                aria-label="Close navigation menu"
                class="lg:hidden p-1.5 rounded-lg text-blue-200 hover:text-white hover:bg-blue-800 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="px-4 py-3 border-b border-blue-800 bg-blue-950/40 shrink-0">
        <div class="text-xs font-semibold uppercase tracking-wider text-blue-300">{{ __('ui.nav.signed_in_as') }}</div>
        <div class="text-sm font-semibold text-white truncate">{{ $currentUser->name }}</div>
        <span class="inline-block mt-1 px-2 py-0.5 text-[11px] font-semibold rounded bg-blue-700 text-blue-100 uppercase">
            {{ $currentUser->role }}
        </span>
    </div>

    <!-- Mobile Quick Actions inside Hamburger Menu -->
    <div class="px-3 pt-3 pb-1 space-y-2 lg:hidden border-b border-blue-800/80">
        @if ($currentUser->hasRole('admin', 'operator'))
            <a href="{{ route('shipments.create') }}" class="flex items-center justify-center w-full px-3 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm shadow-sm">
                {{ __('ui.nav.new_shipment') }}
            </a>
        @endif
        <div class="flex items-center justify-between px-1 pb-2 text-xs text-blue-200">
            <span>Language / Bahasa</span>
            <div class="inline-flex rounded-lg border border-blue-700 bg-blue-950/60 p-0.5 font-semibold">
                <a href="{{ route('lang.switch', 'en') }}" class="px-2.5 py-1 rounded-md {{ $activeLocale === 'en' ? 'bg-blue-600 text-white' : 'text-blue-200 hover:bg-blue-800' }}">EN</a>
                <a href="{{ route('lang.switch', 'id') }}" class="px-2.5 py-1 rounded-md {{ $activeLocale === 'id' ? 'bg-blue-600 text-white' : 'text-blue-200 hover:bg-blue-800' }}">ID</a>
            </div>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-3 py-2.5 lg:py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800' }}">
            <span>{{ __('ui.nav.dashboard') }}</span>
        </a>

        <a href="{{ route('shipments.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 lg:py-2 rounded-lg {{ request()->routeIs('shipments.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800' }}">
            <span>{{ $currentUser->isCustomer() ? __('ui.nav.my_shipments') : __('ui.nav.shipments') }}</span>
        </a>

        <a href="{{ route('map.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 lg:py-2 rounded-lg {{ request()->routeIs('map.index') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800' }}">
            <span>{{ __('ui.nav.global_map') }}</span>
        </a>

        <a href="{{ route('exceptions.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 lg:py-2 rounded-lg {{ request()->routeIs('exceptions.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800' }}">
            <span>{{ __('ui.nav.exceptions') }}</span>
        </a>

        <a href="{{ route('notifications.index') }}" class="flex items-center justify-between px-3 py-2.5 lg:py-2 rounded-lg {{ request()->routeIs('notifications.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800' }}">
            <span>{{ __('ui.nav.notifications') }}</span>
            @if ($unreadNotificationsCount > 0)
                <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-rose-500 text-white">{{ $unreadNotificationsCount }}</span>
            @endif
        </a>

        @if ($currentUser->isAdmin())
            <div class="pt-4 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-blue-300">{{ __('ui.nav.administration') }}</div>
            <a href="{{ route('carriers.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 lg:py-2 rounded-lg {{ request()->routeIs('carriers.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800' }}">
                <span>{{ __('ui.nav.carriers') }}</span>
            </a>
            <a href="{{ route('locations.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 lg:py-2 rounded-lg {{ request()->routeIs('locations.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800' }}">
                <span>{{ __('ui.nav.locations') }}</span>
            </a>
            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 lg:py-2 rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800' }}">
                <span>{{ __('ui.nav.users_thresholds') }}</span>
            </a>
            <a href="{{ route('admin.audit-logs.index') }}" class="flex items-center gap-2.5 px-3 py-2.5 lg:py-2 rounded-lg {{ request()->routeIs('admin.audit-logs.*') ? 'bg-blue-600 text-white font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800' }}">
                <span>{{ __('ui.nav.audit_logs') }}</span>
            </a>
        @endif
    </nav>

    <div class="p-3 border-t border-blue-800 shrink-0">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full px-3 py-2.5 lg:py-2 rounded-lg text-sm font-medium text-blue-100 hover:bg-rose-600/20 hover:text-rose-200 text-left transition">
                {{ __('ui.nav.sign_out') }}
            </button>
        </form>
    </div>
</aside>

<!-- Main content -->
<div class="flex-1 flex flex-col min-w-0 w-full overflow-x-hidden">
    <header class="h-16 bg-white border-b border-blue-100 flex items-center justify-between gap-2 px-3 sm:px-6 sticky top-0 z-30">
        <div class="flex items-center gap-2.5 min-w-0">
            <button type="button"
                    id="hamburger-btn"
                    onclick="toggleMobileMenu(true)"
                    aria-label="{{ __('ui.common.menu') }}"
                    aria-controls="sidebar"
                    aria-expanded="false"
                    class="lg:hidden shrink-0 p-2 rounded-lg border border-blue-200 bg-blue-50/70 text-blue-800 hover:bg-blue-100 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <h1 class="text-base sm:text-xl font-bold text-blue-950 truncate">@yield('header', __('ui.dashboard.title'))</h1>
        </div>
        <div class="flex items-center gap-2 sm:gap-3 text-sm shrink-0">
            <!-- Bilingual Language Switcher (EN / ID) -->
            <div class="hidden sm:inline-flex rounded-lg border border-blue-200 bg-blue-50/70 p-0.5 text-xs font-semibold">
                <a href="{{ route('lang.switch', 'en') }}" class="px-2 py-1 rounded-md {{ $activeLocale === 'en' ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-800 hover:bg-blue-100' }}">EN</a>
                <a href="{{ route('lang.switch', 'id') }}" class="px-2 py-1 rounded-md {{ $activeLocale === 'id' ? 'bg-blue-600 text-white shadow-sm' : 'text-blue-800 hover:bg-blue-100' }}">ID</a>
            </div>

            @if ($currentUser->hasRole('admin', 'operator'))
                <a href="{{ route('shipments.create') }}" class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs sm:text-sm">
                    {{ __('ui.nav.new_shipment') }}
                </a>
            @endif
            <a href="{{ route('notifications.index') }}" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-blue-50 sm:bg-transparent text-blue-700 hover:text-blue-900 font-semibold text-xs sm:text-sm">
                <span class="hidden xs:inline sm:inline">{{ __('ui.nav.alerts') }}</span>
                <span class="px-1.5 py-0.5 rounded-full {{ $unreadNotificationsCount > 0 ? 'bg-rose-500 text-white' : 'bg-blue-100 text-blue-800' }} text-[11px]">{{ $unreadNotificationsCount }}</span>
            </a>
        </div>
    </header>

    <main class="flex-1 p-3 sm:p-6 max-w-7xl w-full mx-auto space-y-5 sm:space-y-6">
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

<script>
function toggleMobileMenu(open) {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const btn = document.getElementById('hamburger-btn');
    if (!sidebar || !backdrop) return;

    if (open) {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
        document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
        if (btn) btn.setAttribute('aria-expanded', 'true');
    } else {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
        if (btn) btn.setAttribute('aria-expanded', 'false');
    }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') toggleMobileMenu(false);
});
</script>
@stack('scripts')
</body>
</html>
