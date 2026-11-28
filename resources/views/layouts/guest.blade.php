<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="app-locale" content="{{ app()->getLocale() }}">
    <title>@yield('title', 'Munthe Cargo') - {{ __('ui.brand_subtitle') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-emerald-950 via-teal-900 to-stone-900 text-teal-100 flex flex-col justify-center py-10 px-4">
    @php $activeLocale = app()->getLocale(); @endphp

    <div class="sm:mx-auto sm:w-full sm:max-w-md flex justify-end mb-3">
        <div class="inline-flex rounded-lg border border-teal-700 bg-emerald-950/70 p-0.5 text-xs font-semibold">
            <a href="{{ route('lang.switch', 'en') }}" class="px-2.5 py-1 rounded-md {{ $activeLocale === 'en' ? 'bg-amber-400 text-slate-950' : 'text-teal-200 hover:bg-teal-800' }}">English (EN)</a>
            <a href="{{ route('lang.switch', 'id') }}" class="px-2.5 py-1 rounded-md {{ $activeLocale === 'id' ? 'bg-amber-400 text-slate-950' : 'text-teal-200 hover:bg-teal-800' }}">Indonesia (ID)</a>
        </div>
    </div>

    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center mb-6">
        <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-xl bg-emerald-950/80 border border-teal-700 shadow-md">
            <span class="w-3 h-3 rounded-full bg-amber-400"></span>
            <span class="text-xl font-bold tracking-tight text-white">Munthe Cargo</span>
        </div>
        <p class="mt-2 text-sm text-teal-200">{{ __('ui.brand_subtitle') }}</p>
    </div>

    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white text-slate-900 rounded-2xl shadow-2xl border border-teal-200/40 p-6 sm:p-8">
            @if (session('success'))
                <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</body>
</html>
