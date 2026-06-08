@props(['padding' => 'p-6', 'hover' => false, 'class' => ''])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-surface-200/60 shadow-sm ' . ($hover ? 'card-hover' : '') . ' ' . $padding . ' ' . $class]) }}>
    @if(isset($header))
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-semibold text-surface-800">{{ $header }}</h3>
            @if(isset($action))
                <div>{{ $action }}</div>
            @endif
        </div>
    @endif
    {{ $slot }}
</div>
