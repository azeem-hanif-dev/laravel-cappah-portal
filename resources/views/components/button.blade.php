@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'type' => 'button',
    'href' => null,
])

@php
$baseClasses = 'inline-flex items-center justify-center gap-2 font-semibold rounded-xl transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-neutral-400/30 focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed active:scale-[0.97]';

$variantClasses = [
    'primary' => 'bg-primary-600 text-white hover:bg-primary-700',
    'secondary' => 'bg-neutral-100 text-neutral-700 hover:bg-neutral-200',
    'outline' => 'border-2 border-neutral-300 text-neutral-700 hover:bg-neutral-50',
    'danger' => 'bg-danger-600 text-white',
    'success' => 'bg-success-600 text-white',
    'ghost' => 'text-neutral-600 hover:bg-neutral-100',
];

$sizeClasses = [
    'xs' => 'text-xs px-2.5 py-1.5',
    'sm' => 'text-sm px-3.5 py-2',
    'md' => 'text-sm px-4 py-2.5',
    'lg' => 'text-base px-5 py-3',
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
