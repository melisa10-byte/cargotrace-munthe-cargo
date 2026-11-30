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
    <style>
        .sidebar-scroll::-webkit-scrollbar { width: 5px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(147, 197, 253, 0.25); border-radius: 9999px; }
        .sidebar-scroll::-webkit-scrollbar-thumb:hover { background: rgba(147, 197, 253, 0.45); }
    </style>
</head>
<body class="bg-blue-50/40 text-slate-800 min-h-screen overflow-x-hidden">
@php
    $currentUser = auth()->user();
    $unreadNotificationsCount = \App\Models\Notification::where('user_id', $currentUser->id)
        ->where('is_read', false)
        ->count();
    $activeLocale = app()->getLocale();
    $userInitial = strtoupper(mb_substr($currentUser->name, 0, 1));
    $navLinkBase = 'group flex items-center gap-3 px-3 py-2.5 lg:py-2 rounded-xl text-sm transition-all duration-150';
    $navActive = 'bg-blue-600 text-white font-semibold shadow-md shadow-blue-950/40 ring-1 ring-blue-400/40';
    $navIdle = 'text-blue-100/85 hover:bg-white/10 hover:text-white';
@endphp

<!-- Mobile Backdrop Overlay -->
<div id="sidebar-backdrop"
     onclick="toggleMobileMenu(false)"
     class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-[2px] hidden lg:hidden transition-opacity"></div>

<!-- Fixed Non-Scrolling Sidebar (Desktop) & Slide-Over Hamburger Drawer (Mobile) -->
<aside id="sidebar"
       aria-label="Main Navigation"
       class="fixed inset-y-0 left-0 z-50 w-72 lg:w-64 h-full h-[100dvh] max-h-screen bg-gradient-to-b from-blue-950 via-blue-900 to-blue-950 text-blue-100 border-r border-blue-800/70 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out flex flex-col shadow-2xl">
    <!-- Brand Header -->
    <div class="h-16 flex items-center justify-between px-4 border-b border-blue-800/70 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-blue-600/90 ring-1 ring-blue-400/40 flex items-center justify-center shadow-inner text-white">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                </svg>
            </div>
            <div class="leading-tight">
                <span class="block font-bold text-base tracking-tight text-white">Munthe Cargo</span>
                <span class="block text-[10px] font-medium uppercase tracking-widest text-blue-300/80">Logistics Hub</span>
            </div>
        </a>
        <button type="button"
                onclick="toggleMobileMenu(false)"
                aria-label="Close navigation menu"
                class="lg:hidden p-1.5 rounded-lg text-blue-200 hover:text-white hover:bg-white/10 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- User Profile Card (With Mobile Quick Logout) -->
    <div class="mx-3 mt-3 p-3 rounded-xl bg-blue-950/60 border border-blue-800/70 flex items-center justify-between gap-2 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 text-white font-bold text-sm flex items-center justify-center shrink-0 shadow">
                {{ $userInitial }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-blue-300/80">{{ __('ui.nav.signed_in_as') }}</div>
                <div class="text-sm font-semibold text-white truncate">{{ $currentUser->name }}</div>
                <span class="inline-block mt-0.5 px-2 py-0.5 text-[10px] font-bold rounded-md bg-blue-500/20 border border-blue-400/30 text-blue-200 uppercase tracking-wide">
                    {{ $currentUser->role }}
                </span>
            </div>
        </div>
        <!-- Quick Sign Out in Profile Card (Visible on Mobile) -->
        <form method="POST" action="{{ route('logout') }}" class="shrink-0 lg:hidden">
            @csrf
            <button type="submit"
                    title="{{ __('ui.nav.sign_out') }}"
                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-600/30 hover:bg-rose-600 text-rose-200 hover:text-white border border-rose-500/40 text-xs font-semibold shadow-sm transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span>{{ __('ui.nav.sign_out') }}</span>
            </button>
        </form>
    </div>

    <!-- Mobile Quick Actions inside Hamburger Menu -->
    <div class="px-3 pt-3 pb-2 space-y-2 lg:hidden border-b border-blue-800/60 shrink-0">
        @if ($currentUser->hasRole('admin', 'operator'))
            <a href="{{ route('shipments.create') }}" class="flex items-center justify-center w-full px-3 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-sm shadow-sm">
                {{ __('ui.nav.new_shipment') }}
            </a>
        @endif
        <div class="flex items-center justify-between px-1 text-xs text-blue-200">
            <span>Language / Bahasa</span>
            <div class="inline-flex rounded-lg border border-blue-700 bg-blue-950/70 p-0.5 font-semibold">
                <a href="{{ route('lang.switch', 'en') }}" class="px-2.5 py-1 rounded-md {{ $activeLocale === 'en' ? 'bg-blue-600 text-white' : 'text-blue-200 hover:bg-blue-800' }}">EN</a>
                <a href="{{ route('lang.switch', 'id') }}" class="px-2.5 py-1 rounded-md {{ $activeLocale === 'id' ? 'bg-blue-600 text-white' : 'text-blue-200 hover:bg-blue-800' }}">ID</a>
            </div>
        </div>
    </div>

    <!-- Scrollable Navigation Area (Independent from Main Content Scroll) -->
    <nav class="flex-1 overflow-y-auto sidebar-scroll px-3 py-4 space-y-1">
        <a href="{{ route('dashboard') }}" class="{{ $navLinkBase }} {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span class="truncate">{{ __('ui.nav.dashboard') }}</span>
        </a>

        <a href="{{ route('shipments.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('shipments.*') ? $navActive : $navIdle }}">
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            <span class="truncate">{{ $currentUser->isCustomer() ? __('ui.nav.my_shipments') : __('ui.nav.shipments') }}</span>
        </a>

        <a href="{{ route('map.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('map.index') ? $navActive : $navIdle }}">
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="truncate">{{ __('ui.nav.global_map') }}</span>
        </a>

        <a href="{{ route('exceptions.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('exceptions.*') ? $navActive : $navIdle }}">
            <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span class="truncate">{{ __('ui.nav.exceptions') }}</span>
        </a>

        <a href="{{ route('notifications.index') }}" class="{{ $navLinkBase }} justify-between {{ request()->routeIs('notifications.*') ? $navActive : $navIdle }}">
            <span class="flex items-center gap-3 min-w-0">
                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <span class="truncate">{{ __('ui.nav.notifications') }}</span>
            </span>
            @if ($unreadNotificationsCount > 0)
                <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-rose-500 text-white shadow-sm">{{ $unreadNotificationsCount }}</span>
            @endif
        </a>

        @if ($currentUser->isAdmin())
            <div class="pt-4 pb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-blue-300/75 border-t border-blue-800/50 mt-3">
                {{ __('ui.nav.administration') }}
            </div>

            <a href="{{ route('carriers.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('carriers.*') ? $navActive : $navIdle }}">
                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                </svg>
                <span class="truncate">{{ __('ui.nav.carriers') }}</span>
            </a>

            <a href="{{ route('locations.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('locations.*') ? $navActive : $navIdle }}">
                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span class="truncate">{{ __('ui.nav.locations') }}</span>
            </a>

            <a href="{{ route('admin.users.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.users.*') ? $navActive : $navIdle }}">
                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <span class="truncate">{{ __('ui.nav.users_thresholds') }}</span>
            </a>

            <a href="{{ route('admin.audit-logs.index') }}" class="{{ $navLinkBase }} {{ request()->routeIs('admin.audit-logs.*') ? $navActive : $navIdle }}">
                <svg class="w-4 h-4 shrink-0 opacity-85" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span class="truncate">{{ __('ui.nav.audit_logs') }}</span>
            </a>
        @endif

        <!-- Sign Out inside Scrollable Nav (Especially for Mobile view) -->
        <div class="pt-3 mt-3 border-t border-blue-800/60 lg:hidden">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-rose-200 bg-rose-600/20 border border-rose-500/30 hover:bg-rose-600/30 transition text-left">
                    <svg class="w-4 h-4 shrink-0 text-rose-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span>{{ __('ui.nav.sign_out') }}</span>
                </button>
            </form>
        </div>
    </nav>

    <!-- Fixed Bottom Sign Out Footer (Always visible & padded for mobile safe areas) -->
    <div class="p-3 pb-6 lg:pb-3 border-t border-blue-800/80 bg-blue-950/95 shrink-0 shadow-lg">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center justify-center lg:justify-start gap-3 px-3 py-2.5 lg:py-2 rounded-xl text-sm font-semibold text-rose-200 lg:text-blue-100/90 bg-rose-600/25 lg:bg-transparent border border-rose-500/35 lg:border-transparent hover:bg-rose-600/40 hover:text-white text-left transition">
                <svg class="w-4 h-4 shrink-0 text-rose-300 lg:text-blue-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span>{{ __('ui.nav.sign_out') }}</span>
            </button>
        </form>
    </div>
</aside>

<!-- Main Content Wrapper (Offset by Fixed Sidebar Width on Desktop) -->
<div class="flex-1 flex flex-col min-w-0 w-full min-h-screen lg:pl-64 overflow-x-hidden">
    <header class="h-16 bg-white/95 backdrop-blur-sm border-b border-blue-100 flex items-center justify-between gap-2 px-3 sm:px-6 sticky top-0 z-30">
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
                <a href="{{ route('shipments.create') }}" class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs sm:text-sm shadow-sm">
                    {{ __('ui.nav.new_shipment') }}
                </a>
            @endif
            <a href="{{ route('notifications.index') }}" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-blue-50 sm:bg-transparent text-blue-700 hover:text-blue-900 font-semibold text-xs sm:text-sm">
                <span class="hidden sm:inline">{{ __('ui.nav.alerts') }}</span>
                <span class="px-1.5 py-0.5 rounded-full {{ $unreadNotificationsCount > 0 ? 'bg-rose-500 text-white' : 'bg-blue-100 text-blue-800' }} text-[11px]">{{ $unreadNotificationsCount }}</span>
            </a>

            <!-- Mobile Quick Logout in Top Header -->
            <form method="POST" action="{{ route('logout') }}" class="inline-flex lg:hidden">
                @csrf
                <button type="submit"
                        title="{{ __('ui.nav.sign_out') }}"
                        class="p-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100 transition"
                        aria-label="{{ __('ui.nav.sign_out') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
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
