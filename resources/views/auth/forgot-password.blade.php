@extends('components.layouts.auth')

@section('content')
    @section('title', 'Forgot Password')

    <div class="bg-white rounded-2xl shadow-xl border border-surface-200/60 p-8">
        <div class="text-center mb-8">
            <div class="w-14 h-14 rounded-2xl bg-primary-50 flex items-center justify-center mx-auto mb-4">
                <x-icons.icon name="key" class="w-7 h-7 text-primary-600" />
            </div>
            <h1 class="text-2xl font-bold text-surface-900">Forgot password?</h1>
            <p class="text-sm text-surface-500 mt-2">No worries! Enter your email and we&apos;ll send you a reset link.</p>
        </div>

        <form class="space-y-5">
            <x-form-input label="Email Address" name="email" type="email" placeholder="you@company.com" required icon="mail" />

            <x-button variant="primary" size="lg" class="w-full" icon="mail">
                Send Reset Link
            </x-button>
        </form>

        <div class="text-center mt-6">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-surface-600 hover:text-primary-600 transition-colors">
                <x-icons.icon name="arrow-left" class="w-4 h-4" />
                Back to sign in
            </a>
        </div>
    </div>

    <p class="text-center text-xs text-surface-400 mt-6">
        &copy; {{ date('Y') }} CAPPAH Enterprise. All rights reserved.
    </p>

@endsection
