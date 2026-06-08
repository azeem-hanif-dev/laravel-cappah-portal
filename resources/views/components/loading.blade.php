@props(['text' => 'Loading...', 'size' => 'md'])

@php
$sizeClasses = [
    'sm' => 'w-5 h-5',
    'md' => 'w-8 h-8',
    'lg' => 'w-12 h-12',
];
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center py-8 gap-3']) }}>
    <div class="{{ $sizeClasses[$size] ?? 'w-8 h-8' }} relative">
        <div class="absolute inset-0 rounded-full border-2 border-surface-200"></div>
        <div class="absolute inset-0 rounded-full border-2 border-primary-500 border-t-transparent animate-spin"></div>
    </div>
    @if($text)
        <p class="text-sm text-surface-400 font-medium">{{ $text }}</p>
    @endif
</div>
