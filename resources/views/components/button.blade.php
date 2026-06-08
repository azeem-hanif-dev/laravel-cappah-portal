@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'type' => 'button',
    'href' => null,
])

@php
$baseClasses = 'inline-flex items-center justify-center gap-2 font-semibold rounded-xl transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed active:scale-[0.97]';

$variantClasses = [
    'primary' => 'bg-primary-600 text-white hover:bg-primary-700 focus:ring-primary-500/30 shadow-sm shadow-primary-500/20',
    'secondary' => 'bg-surface-100 text-surface-700 hover:bg-surface-200 focus:ring-surface-400/30',
    'success' => 'bg-success-600 text-white hover:bg-success-700 focus:ring-success-500/30 shadow-sm shadow-success-500/20',
    'danger' => 'bg-danger-600 text-white hover:bg-danger-700 focus:ring-danger-500/30 shadow-sm shadow-danger-500/20',
    'warning' => 'bg-warning-500 text-white hover:bg-warning-600 focus:ring-warning-400/30 shadow-sm shadow-warning-500/20',
    'info' => 'bg-info-600 text-white hover:bg-info-700 focus:ring-info-500/30 shadow-sm shadow-info-500/20',
    'ghost' => 'text-surface-600 hover:bg-surface-100 hover:text-surface-800 focus:ring-surface-400/30',
    'outline' => 'border-2 border-surface-300 text-surface-700 hover:bg-surface-50 hover:border-surface-400 focus:ring-surface-400/30',
    'white' => 'bg-white text-surface-700 hover:bg-surface-50 border border-surface-200 focus:ring-surface-400/30 shadow-sm',
];

$sizeClasses = [
    'xs' => 'text-xs px-2.5 py-1.5 rounded-lg',
    'sm' => 'text-sm px-3.5 py-2 rounded-lg',
    'md' => 'text-sm px-4 py-2.5 rounded-xl',
    'lg' => 'text-base px-5 py-3 rounded-xl',
    'xl' => 'text-base px-6 py-3.5 rounded-xl',
];

$classes = $baseClasses . ' ' . ($variantClasses[$variant] ?? $variantClasses['primary']) . ' ' . ($sizeClasses[$size] ?? $sizeClasses['md']) . ' ' . $attributes->get('class');
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes])->except(['class']) }}>
        @if($icon)
            <x-icons.icon name="{{ $icon }}" class="w-4 h-4" />
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes])->except(['class']) }}>
        @if($icon)
            <x-icons.icon name="{{ $icon }}" class="w-4 h-4" />
        @endif
        {{ $slot }}
    </button>
@endif
