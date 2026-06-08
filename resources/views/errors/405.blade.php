@extends('components.layouts.auth')

@section('content')
<div class="text-center">
    <div class="w-20 h-20 bg-danger-100 rounded-full flex items-center justify-center mx-auto mb-6">
        <svg class="w-10 h-10 text-danger-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
        </svg>
    </div>
    <h1 class="text-4xl font-bold text-surface-900 mb-2">405</h1>
    <p class="text-surface-500 mb-6">Access Denied. You do not have permission to view this page.</p>
    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary-600 text-white rounded-xl font-semibold text-sm hover:bg-primary-700 transition-colors">
        Back to Dashboard
    </a>
</div>
@endsection
