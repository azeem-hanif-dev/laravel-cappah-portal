<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'CAPPAH Enterprise')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-screen bg-neutral-50 antialiased">
    <!-- Background pattern overlay -->
    <div class="fixed inset-0 -z-10 opacity-[0.02]" style="background-image: url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%23000000\' fill-opacity=\'1\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E')"></div>

    <div class="flex min-h-screen">
        <!-- Left Panel: Branding -->
        <div class="hidden lg:flex lg:w-1/2 bg-neutral-900 relative overflow-hidden flex-col items-center justify-center px-12">
            <!-- Subtle pattern -->
            <div class="absolute inset-0 opacity-[0.04]" style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 24px 24px;"></div>
            <!-- Gradient overlay -->
            <div class="absolute inset-0 bg-gradient-to-br from-neutral-900 via-neutral-900 to-neutral-800"></div>

            <div class="relative z-10 text-center">
                <div class="w-16 h-16 rounded-2xl bg-white flex items-center justify-center mx-auto mb-6 shadow-2xl">
                    <span class="text-neutral-900 font-extrabold text-2xl tracking-tight">C</span>
                </div>
                <h1 class="text-4xl font-extrabold text-white tracking-tight mb-3">CAPPAH</h1>
                <p class="text-lg text-neutral-400 font-medium mb-8">Enterprise Resource Platform</p>
                <div class="flex gap-6 justify-center text-neutral-500 text-sm">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-[1px] bg-neutral-700"></span>
                        <span>Efficient</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-[1px] bg-neutral-700"></span>
                        <span>Reliable</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-[1px] bg-neutral-700"></span>
                        <span>Secure</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Panel: Form -->
        <div class="flex-1 flex items-center justify-center p-4 sm:p-8">
            <div class="w-full max-w-md">
                <!-- Mobile Logo (visible only on small screens) -->
                <div class="flex justify-center mb-8 lg:hidden">
                    <a href="/" class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-neutral-900 flex items-center justify-center">
                            <span class="text-white font-extrabold text-lg tracking-tight">C</span>
                        </div>
                        <span class="text-xl font-bold text-neutral-900 tracking-tight">CAPPAH</span>
                    </a>
                </div>

                <!-- Card -->
                <div class="bg-white rounded-2xl shadow-xl border border-neutral-100 p-6 sm:p-8 animate-fade-in-up">
                    @yield('content')
                </div>

                <p class="text-center text-xs text-neutral-400 mt-6">
                    &copy; {{ date('Y') }} CAPPAH Enterprise. All rights reserved.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
