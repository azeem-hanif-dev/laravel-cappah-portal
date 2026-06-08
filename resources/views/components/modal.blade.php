@props([
    'id' => 'modal',
    'title' => '',
    'size' => 'md',
    'maxWidth' => '',
])

@php
$sizeClasses = [
    'sm' => 'max-w-sm',
    'md' => 'max-w-lg',
    'lg' => 'max-w-2xl',
    'xl' => 'max-w-4xl',
    '2xl' => 'max-w-6xl',
    'full' => 'max-w-[calc(100vw-2rem)]',
];
$maxWidthClass = $maxWidth ?: ($sizeClasses[$size] ?? 'max-w-lg');
@endphp

<div
    x-data="{ open: false }"
    x-show="open"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-[60] flex items-center justify-center p-4"
    x-cloak
    @keydown.escape.window="open = false"
>
    <!-- Backdrop -->
    <div class="absolute inset-0 bg-surface-900/60 backdrop-blur-sm" @click="open = false"></div>

    <!-- Modal Content -->
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 scale-95 translate-y-4"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-4"
        class="relative w-full {{ $maxWidthClass }} bg-white rounded-2xl shadow-2xl overflow-hidden"
        @click.stop=""
    >
        <!-- Header -->
        @if($title)
            <div class="flex items-center justify-between px-6 py-4 border-b border-surface-100">
                <h3 class="text-lg font-semibold text-surface-800">{{ $title }}</h3>
                <button
                    @click="open = false"
                    class="p-1.5 rounded-lg text-surface-400 hover:text-surface-600 hover:bg-surface-100 transition-colors"
                >
                    <x-icons.icon name="x" class="w-5 h-5" />
                </button>
            </div>
        @endif

        <!-- Body -->
        <div class="px-6 py-5">
            {{ $slot }}
        </div>

        <!-- Footer -->
        @if(isset($footer))
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-surface-100 bg-surface-50/50">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
