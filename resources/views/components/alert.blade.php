@props([
    'type' => 'info',
    'dismissible' => true,
    'icon' => null,
])

@php
$typeClasses = [
    'info' => ['bg' => 'bg-info-50 border-info-200', 'icon' => 'text-info-500', 'text' => 'text-info-800', 'iconName' => 'info'],
    'success' => ['bg' => 'bg-success-50 border-success-200', 'icon' => 'text-success-500', 'text' => 'text-success-800', 'iconName' => 'check-circle'],
    'warning' => ['bg' => 'bg-warning-50 border-warning-200', 'icon' => 'text-warning-500', 'text' => 'text-warning-800', 'iconName' => 'alert-triangle'],
    'danger' => ['bg' => 'bg-danger-50 border-danger-200', 'icon' => 'text-danger-500', 'text' => 'text-danger-800', 'iconName' => 'alert-circle'],
];
$c = $typeClasses[$type] ?? $typeClasses['info'];
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 -translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 -translate-y-2"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 p-4 rounded-2xl border ' . $c['bg'] . ' ' . $c['text']]) }}
    role="alert"
>
    <div class="shrink-0 mt-0.5">
        <x-icons.icon name="{{ $icon ?? $c['iconName'] }}" class="w-5 h-5 {{ $c['icon'] }}" />
    </div>
    <div class="flex-1 min-w-0">
        @if(isset($title))
            <h4 class="text-sm font-semibold mb-1">{{ $title }}</h4>
        @endif
        <div class="text-sm">{{ $slot }}</div>
    </div>
    @if($dismissible)
        <button @click="show = false" class="shrink-0 p-1 rounded-lg hover:bg-black/5 transition-colors">
            <x-icons.icon name="x" class="w-4 h-4" />
        </button>
    @endif
</div>
