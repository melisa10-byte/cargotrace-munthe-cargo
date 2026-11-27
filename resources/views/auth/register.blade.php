@extends('layouts.guest')

@section('title', 'Register')

@section('content')
<h2 class="text-xl font-bold text-slate-900 mb-1">Create Customer Account</h2>
<p class="text-sm text-slate-500 mb-6">Register to track your shipments, ETAs, routes, and alerts.</p>

<form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
    @csrf
    <div>
        <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
    </div>

    <div>
        <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label for="company_name" class="block text-sm font-medium text-slate-700 mb-1">Company</label>
            <input id="company_name" name="company_name" type="text" value="{{ old('company_name') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>
        <div>
            <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Phone</label>
            <input id="phone" name="phone" type="text" value="{{ old('phone') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
        </div>
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password (min. 8 characters)</label>
        <input id="password" name="password" type="password" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
    </div>

    <div>
        <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirm Password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500">
    </div>

    <button type="submit" class="w-full py-2.5 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm transition">
        Create Account
    </button>
</form>

<p class="mt-4 text-center text-sm text-slate-600">
    Already registered? <a href="{{ route('login') }}" class="text-blue-600 hover:text-blue-700 font-medium">Sign in</a>
</p>
@endsection
