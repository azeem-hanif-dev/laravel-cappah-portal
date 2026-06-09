@props([
    'label' => '',
    'name' => '',
    'type' => 'text',
    'placeholder' => '',
    'value' => '',
    'required' => false,
    'disabled' => false,
    'helper' => '',
    'error' => '',
    'icon' => null,
    'hint' => '',
])

<div {{ $attributes->only(['class']) }}>
    @if($label)
        <label for="{{ $name }}" class="block text-sm font-semibold text-neutral-700 mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-danger-600 ml-0.5">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        @if($icon)
            <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-neutral-400 pointer-events-none">
                <x-icons.icon name="{{ $icon }}" class="w-4 h-4" />
            </div>
        @endif

        @if($type === 'textarea')
            <textarea
                name="{{ $name }}"
                id="{{ $name }}"
                rows="4"
                placeholder="{{ $placeholder }}"
                {{ $required ? 'required' : '' }}
                {{ $disabled ? 'disabled' : '' }}
                {{ $attributes->except(['class'])->merge([
                    'class' => 'w-full px-4 py-2.5 text-sm border rounded-xl transition-all
                               placeholder:text-neutral-400
                               ' . ($error ? 'border-danger-300 bg-danger-50/30 focus:ring-2 focus:ring-danger-500/20 focus:border-danger-400' : 'border-neutral-300 focus:ring-2 focus:ring-neutral-900/10 focus:border-neutral-900')
                               . ' ' . ($icon ? 'pl-10' : '')
                               . ' ' . ($disabled ? 'bg-neutral-100 text-neutral-500 cursor-not-allowed' : 'bg-white')
                ]) }}
            >{{ $value }}</textarea>
        @elseif($type === 'select')
            <select
                name="{{ $name }}"
                id="{{ $name }}"
                {{ $required ? 'required' : '' }}
                {{ $disabled ? 'disabled' : '' }}
                {{ $attributes->except(['class'])->merge([
                    'class' => 'w-full px-4 py-2.5 text-sm border rounded-xl transition-all appearance-none
                               ' . ($error ? 'border-danger-300 bg-danger-50/30 focus:ring-2 focus:ring-danger-500/20 focus:border-danger-400' : 'border-neutral-300 focus:ring-2 focus:ring-neutral-900/10 focus:border-neutral-900')
                               . ' ' . ($icon ? 'pl-10' : '')
                               . ' ' . ($disabled ? 'bg-neutral-100 text-neutral-500 cursor-not-allowed' : 'bg-white')
                ]) }}
            >
                {{ $slot }}
            </select>
            <div class="absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none text-neutral-400">
                <x-icons.icon name="chevron-down" class="w-4 h-4" />
            </div>
        @else
            <input
                type="{{ $type }}"
                name="{{ $name }}"
                id="{{ $name }}"
                value="{{ $value }}"
                placeholder="{{ $placeholder }}"
                {{ $required ? 'required' : '' }}
                {{ $disabled ? 'disabled' : '' }}
                {{ $attributes->except(['class'])->merge([
                    'class' => 'w-full px-4 py-2.5 text-sm border rounded-xl transition-all
                               placeholder:text-neutral-400
                               ' . ($error ? 'border-danger-300 bg-danger-50/30 focus:ring-2 focus:ring-danger-500/20 focus:border-danger-400' : 'border-neutral-300 focus:ring-2 focus:ring-neutral-900/10 focus:border-neutral-900')
                               . ' ' . ($icon ? 'pl-10' : '')
                               . ' ' . ($disabled ? 'bg-neutral-100 text-neutral-500 cursor-not-allowed' : 'bg-white')
                ]) }}
            />
        @endif
    </div>

    @if($helper)
        <p class="mt-1.5 text-xs text-neutral-400">{{ $helper }}</p>
    @endif

    @if($error)
        <p class="mt-1.5 text-xs text-danger-600 font-medium">{{ $error }}</p>
    @endif
</div>
