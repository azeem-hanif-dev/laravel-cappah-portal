@props([
    'padding' => 'p-6',
    'variant' => 'default',
    'class' => '',
])

@php
$variantClasses = [
    'default' => 'bg-white',
    'flat' => 'bg-neutral-50',
];
@endphp

<div {{ $attributes->merge(['class' => ($variantClasses[$variant] ?? $variantClasses['default']) . ' rounded-2xl border border-neutral-200 shadow-sm ' . $padding . ' ' . $class]) }}>
    @if(isset($header))
        <div class="flex items-center justify-between pb-5 mb-5 border-b border-neutral-200">
            <h3 class="text-base font-semibold text-neutral-800">{{ $header }}</h3>
            @if(isset($action))
                <div>{{ $action }}</div>
            @endif
        </div>
    @endif
    {{ $slot }}
</div>
