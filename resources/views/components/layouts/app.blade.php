<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light" x-data="{ loaded: false }" x-init="loaded = true; $store.theme.init()">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'CAPPAH Enterprise')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
    </style>

    @stack('styles')
</head>
<body class="bg-neutral-50 text-neutral-800 antialiased" x-data>
    <!-- Page Loader -->
    <div
        x-show="!loaded"
        x-transition:enter="transition-opacity duration-300"
        x-transition:leave="transition-opacity duration-500"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-neutral-50"
        x-init="setTimeout(() => loaded = true, 400)"
    >
        <div class="flex flex-col items-center gap-4">
            <div class="relative w-12 h-12">
                <div class="absolute inset-0 rounded-xl bg-primary-600 animate-pulse"></div>
                <div class="absolute inset-1 rounded-lg bg-neutral-50 flex items-center justify-center">
                    <svg class="w-6 h-6 text-primary-600 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 12a9 9 0 1 1-6.219-8.56" />
                    </svg>
                </div>
            </div>
            <p class="text-sm font-medium text-neutral-400 animate-pulse">Loading CAPPAH Enterprise...</p>
        </div>
    </div>

    <!-- Main Layout -->
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <x-sidebar />

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 transition-all duration-300 ease-[cubic-bezier(0.16,1,0.3,1)]"
             :class="{ 'lg:ml-[72px]': !$store.sidebar.expanded, 'lg:ml-[260px]': $store.sidebar.expanded }">
            <!-- Navbar -->
            <x-navbar />

            <!-- Page Content -->
            <main class="flex-1">
                <div class="px-4 sm:px-6 py-6 animate-fade-in-up">
                    <x-form-feedback />
                    @yield('content')
                </div>
            </main>

            <!-- Footer -->
            <footer class="border-t border-neutral-200 bg-white">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-2 px-4 sm:px-6 py-4">
                    <p class="text-xs text-neutral-400">
                        &copy; {{ date('Y') }} CAPPAH Enterprise. All rights reserved.
                    </p>
                    <div class="flex items-center gap-4">
                        <a href="#" onclick="event.preventDefault(); Swal.fire({title:'Privacy Policy',text:'Available after backend integration.',icon:'info'})" class="text-xs text-neutral-400 hover:text-neutral-600 transition-colors cursor-pointer">Privacy Policy</a>
                        <a href="#" onclick="event.preventDefault(); Swal.fire({title:'Terms of Service',text:'Available after backend integration.',icon:'info'})" class="text-xs text-neutral-400 hover:text-neutral-600 transition-colors cursor-pointer">Terms of Service</a>
                        <a href="#" onclick="event.preventDefault(); Swal.fire({title:'Help Center',text:'Available after backend integration.',icon:'info'})" class="text-xs text-neutral-400 hover:text-neutral-600 transition-colors cursor-pointer">Help Center</a>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <!-- Toast / Alert Container -->
    <div class="fixed top-4 right-4 z-[60] flex flex-col gap-2 max-w-sm w-full pointer-events-none"
         x-data="{ toasts: [] }"
         @notify.window="toasts.push({ id: Date.now(), message: $event.detail.message, type: $event.detail.type || 'info' }); setTimeout(() => toasts.shift(), 5000)">
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-show="true"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-x-4"
                x-transition:enter-end="opacity-100 translate-x-0"
                class="pointer-events-auto bg-white rounded-xl shadow-xl border border-neutral-200 px-4 py-3 flex items-center gap-3"
                :class="{
                    'border-l-4 border-l-success-500': toast.type === 'success',
                    'border-l-4 border-l-danger-500': toast.type === 'error',
                    'border-l-4 border-l-warning-500': toast.type === 'warning',
                    'border-l-4 border-l-neutral-600': toast.type === 'info'
                }"
            >
                <x-icons.icon name="check-circle" class="w-5 h-5 text-success-500 shrink-0" x-show="toast.type === 'success'" />
                <x-icons.icon name="alert-circle" class="w-5 h-5 text-danger-500 shrink-0" x-show="toast.type === 'error'" />
                <x-icons.icon name="alert-triangle" class="w-5 h-5 text-warning-500 shrink-0" x-show="toast.type === 'warning'" />
                <x-icons.icon name="info" class="w-5 h-5 text-neutral-600 shrink-0" x-show="toast.type === 'info'" />
                <p class="text-sm text-neutral-700 flex-1" x-text="toast.message"></p>
            </div>
        </template>
    </div>

    @stack('scripts')
</body>
</html>
