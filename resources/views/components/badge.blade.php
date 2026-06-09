@props([
    'variant' => 'default',
])

@php
$variantClasses = [
    'default' => 'bg-neutral-100 text-neutral-700',
    'success' => 'bg-success-50 text-success-700',
    'warning' => 'bg-warning-50 text-warning-700',
    'danger' => 'bg-danger-50 text-danger-700',
    'info' => 'bg-info-50 text-info-700',
];

$classes = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold ' . ($variantClasses[$variant] ?? $variantClasses['default']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
