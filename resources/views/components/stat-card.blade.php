@props([
    'title' => '',
    'value' => '',
    'icon' => 'activity',
    'trend' => null,
    'trendLabel' => '',
    'color' => 'primary',
    'subtitle' => '',
])

@php
$colorClasses = [
    'primary' => [
        'bg' => 'bg-primary-50',
        'icon' => 'text-primary-600',
        'gradient' => 'from-primary-500/10 to-primary-600/5',
    ],
    'success' => [
        'bg' => 'bg-success-50',
        'icon' => 'text-success-600',
        'gradient' => 'from-success-500/10 to-success-600/5',
    ],
    'warning' => [
        'bg' => 'bg-warning-50',
        'icon' => 'text-warning-600',
        'gradient' => 'from-warning-500/10 to-warning-600/5',
    ],
    'danger' => [
        'bg' => 'bg-danger-50',
        'icon' => 'text-danger-600',
        'gradient' => 'from-danger-500/10 to-danger-600/5',
    ],
    'info' => [
        'bg' => 'bg-info-50',
        'icon' => 'text-info-600',
        'gradient' => 'from-info-500/10 to-info-600/5',
    ],
    'indigo' => [
        'bg' => 'bg-violet-50',
        'icon' => 'text-violet-600',
        'gradient' => 'from-violet-500/10 to-violet-600/5',
    ],
];
$c = $colorClasses[$color] ?? $colorClasses['primary'];
@endphp

<div {{ $attributes->merge(['class' => 'relative bg-white rounded-2xl border border-surface-200/60 shadow-sm p-6 overflow-hidden card-hover group']) }}>
    <!-- Background gradient -->
    <div class="absolute inset-0 bg-gradient-to-br {{ $c['gradient'] }} opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>

    <div class="relative">
        <div class="flex items-start justify-between">
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-surface-500 truncate">{{ $title }}</p>
                <div class="mt-2 flex items-baseline gap-1">
                    <p class="text-2xl font-bold text-surface-900 tracking-tight">{{ $value }}</p>
                    @if($trend !== null)
                        <span class="inline-flex items-center gap-0.5 text-xs font-semibold {{ $trend >= 0 ? 'text-success-600' : 'text-danger-600' }} ml-1">
                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                @if($trend >= 0)
                                    <polyline points="18 15 12 9 6 15"/>
                                @else
                                    <polyline points="6 9 12 15 18 9"/>
                                @endif
                            </svg>
                            {{ abs($trend) }}%
                        </span>
                    @endif
                </div>
                @if($subtitle)
                    <p class="text-xs text-surface-400 mt-1">{{ $subtitle }}</p>
                @endif
            </div>
            <div class="shrink-0 w-11 h-11 {{ $c['bg'] }} rounded-xl flex items-center justify-center">
                <x-icons.icon name="{{ $icon }}" class="w-5 h-5 {{ $c['icon'] }}" />
            </div>
        </div>

        @if($trendLabel)
            <div class="mt-4 pt-4 border-t border-surface-100">
                <p class="text-xs text-surface-400">{{ $trendLabel }}</p>
            </div>
        @endif
    </div>
</div>
