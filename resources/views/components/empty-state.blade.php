@props([
    'icon' => 'folder',
    'title' => 'No data found',
    'description' => 'There are no items to display at the moment.',
    'actionLabel' => null,
    'actionUrl' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center py-12 px-4 text-center']) }}>
    <div class="w-16 h-16 rounded-2xl bg-surface-100 flex items-center justify-center mb-4">
        <x-icons.icon name="{{ $icon }}" class="w-7 h-7 text-surface-400" />
    </div>
    <h3 class="text-base font-semibold text-surface-700 mb-1">{{ $title }}</h3>
    <p class="text-sm text-surface-400 max-w-sm mb-5">{{ $description }}</p>
    @if($actionLabel && $actionUrl)
        <x-button href="{{ $actionUrl }}" variant="primary" size="sm" icon="plus">
            {{ $actionLabel }}
        </x-button>
    @endif
</div>
