@extends('components.layouts.auth')

@section('content')
    @section('title', 'Sign In')

    <div class="bg-white rounded-2xl shadow-xl border border-neutral-200 p-8">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-primary-600 mb-4">
                <svg class="w-7 h-7 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-neutral-900">Welcome back</h1>
            <p class="text-sm text-neutral-500 mt-2">Sign in to your CAPPAH Enterprise account</p>
        </div>

        <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
            @csrf

            @if($errors->any())
                <div class="bg-neutral-50 border border-neutral-200 rounded-xl p-4">
                    <p class="text-sm font-semibold text-neutral-800 mb-0.5">Login Failed</p>
                    <p class="text-sm text-neutral-600">{{ $errors->first() }}</p>
                </div>
            @endif

            <div>
                <label class="block text-sm font-semibold text-neutral-700 mb-1.5">Username</label>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-neutral-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <input
                        type="text"
                        name="username"
                        placeholder="Enter your username"
                        required
                        value="{{ old('username') }}"
                        class="w-full pl-10 pr-4 py-2.5 text-sm bg-white border border-neutral-200 rounded-xl focus:ring-2 focus:ring-neutral-400/20 focus:border-neutral-300 transition-all placeholder:text-neutral-400"
                    />
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-neutral-700 mb-1.5">Password</label>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-neutral-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><rect x="3" y="11" width="18" height="12" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    <input
                        type="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                        class="w-full pl-10 pr-4 py-2.5 text-sm bg-white border border-neutral-200 rounded-xl focus:ring-2 focus:ring-neutral-400/20 focus:border-neutral-300 transition-all placeholder:text-neutral-400"
                    />
                </div>
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" class="w-4 h-4 rounded border-neutral-300 text-primary-600 focus:ring-neutral-400/20" />
                    <span class="text-sm text-neutral-600">Remember me</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-neutral-600 hover:text-neutral-800 transition-colors">Forgot password?</a>
            </div>

            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-semibold text-sm rounded-xl transition-colors shadow-sm">
                Sign In
            </button>
        </form>

        <p class="text-center text-sm text-neutral-500 mt-6">
            Don&apos;t have an account?
            <a href="{{ route('register') }}" class="font-semibold text-neutral-700 hover:text-neutral-900 transition-colors">Create one</a>
        </p>
    </div>

    <p class="text-center text-xs text-neutral-400 mt-6">
        &copy; {{ date('Y') }} CAPPAH Enterprise. All rights reserved.
    </p>

@endsection
