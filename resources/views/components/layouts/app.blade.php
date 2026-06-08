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

    <!-- Inline critical styles for initial render -->
    <style>
        [x-cloak] { display: none !important; }
    </style>

    @stack('styles')
</head>
<body class="bg-surface-50 text-surface-800 antialiased" x-data>
    <!-- Page Loader -->
    <div
        x-show="!loaded"
        x-transition:enter="transition-opacity duration-300"
        x-transition:leave="transition-opacity duration-500"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-surface-50"
        x-init="setTimeout(() => loaded = true, 400)"
    >
        <div class="flex flex-col items-center gap-4">
            <div class="relative w-12 h-12">
                <div class="absolute inset-0 rounded-xl bg-gradient-to-br from-primary-400 to-primary-600 animate-pulse"></div>
                <div class="absolute inset-1 rounded-lg bg-surface-50 flex items-center justify-center">
                    <svg class="w-6 h-6 text-primary-500 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 12a9 9 0 1 1-6.219-8.56" />
                    </svg>
                </div>
            </div>
            <p class="text-sm font-medium text-surface-400 animate-pulse">Loading CAPPAH Enterprise...</p>
        </div>
    </div>

    <!-- Main Layout -->
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <x-sidebar />

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 transition-all duration-300 lg:ml-[280px]" :class="{ 'lg:ml-[80px]': !$store.sidebar.expanded, 'lg:ml-[280px]': $store.sidebar.expanded }">
            <!-- Navbar -->
            <x-navbar />

            <!-- Page Content -->
            <main class="flex-1">
                <div class="p-4 sm:p-6 lg:p-8 animate-fade-in-up">
                    <x-form-feedback />
                    @yield('content')
                </div>
            </main>

            <!-- Footer -->
            <footer class="border-t border-surface-200/60 bg-white/50 backdrop-blur-sm">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-2 px-4 sm:px-6 lg:px-8 py-4">
                    <p class="text-xs text-surface-400">
                        &copy; {{ date('Y') }} CAPPAH Enterprise. All rights reserved.
                    </p>
                    <div class="flex items-center gap-4">
                        <a href="#" onclick="event.preventDefault(); Swal.fire({title:'Privacy Policy',text:'Available after backend integration.',icon:'info'})" class="text-xs text-surface-400 hover:text-surface-600 transition-colors cursor-pointer">Privacy Policy</a>
                        <a href="#" onclick="event.preventDefault(); Swal.fire({title:'Terms of Service',text:'Available after backend integration.',icon:'info'})" class="text-xs text-surface-400 hover:text-surface-600 transition-colors cursor-pointer">Terms of Service</a>
                        <a href="#" onclick="event.preventDefault(); Swal.fire({title:'Help Center',text:'Available after backend integration.',icon:'info'})" class="text-xs text-surface-400 hover:text-surface-600 transition-colors cursor-pointer">Help Center</a>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
