@extends('components.layouts.auth')

@section('content')
    @section('title', 'Sign In')

    <div class="bg-white rounded-2xl shadow-xl border border-surface-200/60 p-8">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-surface-900">Welcome back</h1>
            <p class="text-sm text-surface-500 mt-2">Sign in to your CAPPAH Enterprise account</p>
        </div>

        <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
            @csrf

            @if($errors->any())
                <x-alert type="danger">
                    <x-slot name="title">Login Failed</x-slot>
                    {{ $errors->first() }}
                </x-alert>
            @endif

            <x-form-input
                label="Username"
                name="username"
                type="text"
                placeholder="Enter your username"
                required
                icon="user"
                :value="old('username')"
            />

            <x-form-input
                label="Password"
                name="password"
                type="password"
                placeholder="Enter your password"
                required
                icon="lock"
            />

            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" class="w-4 h-4 rounded-md border-surface-300 text-primary-600 focus:ring-primary-500/20" />
                    <span class="text-sm text-surface-600">Remember me</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-primary-600 hover:text-primary-700 transition-colors">Forgot password?</a>
            </div>

            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white font-semibold text-sm rounded-xl transition-colors shadow-sm">
                <x-icons.icon name="log-in" class="w-5 h-5" />
                Sign In
            </button>

            <div class="relative my-6">
                <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-surface-200"></div></div>
                <div class="relative flex justify-center text-xs"><span class="px-3 bg-white text-surface-400 font-medium">or continue with</span></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-button variant="white" size="md" class="w-full">
                    <svg class="w-5 h-5" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
                    Google
                </x-button>
                <x-button variant="white" size="md" class="w-full">
                    <svg class="w-5 h-5" viewBox="0 0 24 24"><path fill="#1877F2" d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    Facebook
                </x-button>
            </div>
        </form>

        <p class="text-center text-sm text-surface-500 mt-6">
            Don&apos;t have an account?
            <a href="{{ route('register') }}" class="font-semibold text-primary-600 hover:text-primary-700 transition-colors">Create one</a>
        </p>
    </div>

    <p class="text-center text-xs text-surface-400 mt-6">
        &copy; {{ date('Y') }} CAPPAH Enterprise. All rights reserved.
    </p>

@endsection
