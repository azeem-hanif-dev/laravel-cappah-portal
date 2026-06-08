@props([
    'variant' => 'default',
    'size' => 'sm',
    'dot' => false,
])

@php
$variantClasses = [
    'default' => 'bg-surface-100 text-surface-700',
    'primary' => 'bg-primary-50 text-primary-700',
    'success' => 'bg-success-50 text-success-700',
    'warning' => 'bg-warning-50 text-warning-700',
    'danger' => 'bg-danger-50 text-danger-700',
    'info' => 'bg-info-50 text-info-700',
    'indigo' => 'bg-violet-50 text-violet-700',
];

$sizeClasses = [
    'xs' => 'text-[10px] px-1.5 py-0.5',
    'sm' => 'text-xs px-2 py-0.5',
    'md' => 'text-sm px-2.5 py-1',
];

$dotColors = [
    'default' => 'bg-surface-500',
    'primary' => 'bg-primary-500',
    'success' => 'bg-success-500',
    'warning' => 'bg-warning-500',
    'danger' => 'bg-danger-500',
    'info' => 'bg-info-500',
];

$classes = 'inline-flex items-center gap-1 font-semibold rounded-full ' . ($variantClasses[$variant] ?? $variantClasses['default']) . ' ' . ($sizeClasses[$size] ?? $sizeClasses['sm']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotColors[$variant] ?? $dotColors['default'] }}"></span>
    @endif
    {{ $slot }}
</span>
