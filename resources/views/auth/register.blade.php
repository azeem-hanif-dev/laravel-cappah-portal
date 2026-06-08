@extends('components.layouts.auth')

@section('content')
    @section('title', 'Create Account')

    <div class="bg-white rounded-2xl shadow-xl border border-surface-200/60 p-8">
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-surface-900">Create your account</h1>
            <p class="text-sm text-surface-500 mt-2">Get started with CAPPAH Enterprise</p>
        </div>

        <form class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-input label="First Name" name="first_name" placeholder="John" required icon="user" />
                <x-form-input label="Last Name" name="last_name" placeholder="Doe" required icon="user" />
            </div>

            <x-form-input label="Email Address" name="email" type="email" placeholder="you@company.com" required icon="mail" />
            <x-form-input label="Company" name="company" placeholder="Your company name" icon="briefcase" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-input label="Password" name="password" type="password" placeholder="Min. 8 characters" required icon="lock" />
                <x-form-input label="Confirm Password" name="password_confirmation" type="password" placeholder="Re-enter password" required icon="lock" />
            </div>

            <label class="flex items-start gap-2 cursor-pointer">
                <input type="checkbox" class="mt-0.5 w-4 h-4 rounded-md border-surface-300 text-primary-600 focus:ring-primary-500/20" required />
                <span class="text-sm text-surface-600">I agree to the <a href="#" onclick="event.preventDefault(); Swal.fire({title:'Terms of Service',text:'Terms will be available when backend is integrated.',icon:'info'})" class="text-primary-600 hover:text-primary-700 font-medium cursor-pointer">Terms of Service</a> and <a href="#" onclick="event.preventDefault(); Swal.fire({title:'Privacy Policy',text:'Privacy policy will be available when backend is integrated.',icon:'info'})" class="text-primary-600 hover:text-primary-700 font-medium cursor-pointer">Privacy Policy</a></span>
            </label>

            <x-button variant="primary" size="lg" class="w-full" icon="user-plus">
                Create Account
            </x-button>
        </form>

        <p class="text-center text-sm text-surface-500 mt-6">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-primary-600 hover:text-primary-700 transition-colors">Sign in</a>
        </p>
    </div>

    <p class="text-center text-xs text-surface-400 mt-6">
        &copy; {{ date('Y') }} CAPPAH Enterprise. All rights reserved.
    </p>

@endsection
