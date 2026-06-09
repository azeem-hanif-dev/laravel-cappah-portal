@props([
    'title' => '',
    'value' => '',
    'icon' => 'activity',
    'trend' => null,
    'trendLabel' => '',
    'subtitle' => '',
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-neutral-200 shadow-sm p-5']) }}>
    <div class="flex items-start justify-between">
        <div class="flex-1 min-w-0">
            <p class="text-xs text-neutral-500 font-semibold uppercase tracking-wider truncate">{{ $title }}</p>
            <p class="text-2xl font-bold text-neutral-900 mt-1.5">{{ $value }}</p>
            @if($trend !== null)
                <p class="text-xs mt-1 inline-flex items-center gap-0.5 font-semibold {{ $trend >= 0 ? 'text-success-600' : 'text-danger-600' }}">
                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        @if($trend >= 0)
                            <polyline points="18 15 12 9 6 15"/>
                        @else
                            <polyline points="6 9 12 15 18 9"/>
                        @endif
                    </svg>
                    {{ abs($trend) }}%
                </p>
            @endif
            @if($subtitle)
                <p class="text-xs text-neutral-400 mt-1">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="shrink-0 w-10 h-10 rounded-xl bg-neutral-100 flex items-center justify-center">
            <x-icons.icon name="{{ $icon }}" class="w-5 h-5 text-neutral-600" />
        </div>
    </div>

    @if($trendLabel)
        <div class="mt-4 pt-4 border-t border-neutral-100">
            <p class="text-xs text-neutral-400">{{ $trendLabel }}</p>
        </div>
    @endif
</div>
