@extends('layouts.guest')

@section('title', __('ui.auth.sign_in_title'))

@section('content')
<h2 class="text-xl font-bold text-emerald-950 mb-1">{{ __('ui.auth.sign_in_heading') }}</h2>
<p class="text-sm text-slate-500 mb-6">{{ __('ui.auth.sign_in_desc') }}</p>

<form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
    @csrf
    <div>
        <label for="email" class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.auth.email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-slate-700 mb-1">{{ __('ui.auth.password') }}</label>
        <input id="password" name="password" type="password" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
    </div>

    <div class="flex items-center justify-between text-sm">
        <label class="inline-flex items-center gap-2 text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300 text-teal-600">
            <span>{{ __('ui.auth.remember_me') }}</span>
        </label>
        <a href="{{ route('register') }}" class="text-teal-600 hover:text-teal-700 font-medium">{{ __('ui.auth.create_customer_account') }}</a>
    </div>

    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold text-sm transition">
        {{ __('ui.auth.sign_in_btn') }}
    </button>
</form>

<div class="mt-6 pt-5 border-t border-slate-200">
    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">{{ __('ui.auth.demo_accounts') }}</p>
    <div class="grid grid-cols-3 gap-2">
        <button type="button" onclick="fillDemo('admin@cargotrace.local', 'Admin@12345')" class="px-2 py-1.5 text-xs rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium">
            Admin
        </button>
        <button type="button" onclick="fillDemo('operator@cargotrace.local', 'Operator@12345')" class="px-2 py-1.5 text-xs rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium">
            Operator
        </button>
        <button type="button" onclick="fillDemo('customer1@cargotrace.local', 'Customer@12345')" class="px-2 py-1.5 text-xs rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium">
            Customer
        </button>
    </div>
</div>

<script>
function fillDemo(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
}
</script>
@endsection
