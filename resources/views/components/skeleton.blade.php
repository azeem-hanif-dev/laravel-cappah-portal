@props(['type' => 'card', 'count' => 1])

@php
$base = 'animate-pulse bg-surface-200 rounded-lg';
@endphp

@for($i = 0; $i < $count; $i++)
    @if($type === 'card')
        <div class="bg-white rounded-2xl border border-surface-200/60 shadow-sm p-6 {{ $i > 0 ? 'mt-5' : '' }}">
            <div class="flex items-start justify-between">
                <div class="flex-1">
                    <div class="{{ $base }} h-4 w-24"></div>
                    <div class="{{ $base }} h-8 w-16 mt-3"></div>
                    <div class="{{ $base }} h-3 w-32 mt-2"></div>
                </div>
                <div class="{{ $base }} w-11 h-11 rounded-xl"></div>
            </div>
        </div>
    @elseif($type === 'table')
        <div class="bg-white rounded-2xl border border-surface-200/60 shadow-sm overflow-hidden {{ $i > 0 ? 'mt-5' : '' }}">
            <div class="p-6 border-b border-surface-100">
                <div class="flex gap-4">
                    <div class="{{ $base }} h-5 w-16"></div>
                    <div class="{{ $base }} h-5 w-16"></div>
                    <div class="{{ $base }} h-5 w-16"></div>
                    <div class="{{ $base }} h-5 w-16"></div>
                </div>
            </div>
            @for($j = 0; $j < 5; $j++)
                <div class="p-4 border-b border-surface-100 flex gap-4">
                    <div class="{{ $base }} h-4 flex-1"></div>
                    <div class="{{ $base }} h-4 w-24"></div>
                    <div class="{{ $base }} h-4 w-20"></div>
                    <div class="{{ $base }} h-4 w-16"></div>
                </div>
            @endfor
        </div>
    @elseif($type === 'chart')
        <div class="bg-white rounded-2xl border border-surface-200/60 shadow-sm p-6 {{ $i > 0 ? 'mt-5' : '' }}">
            <div class="flex items-center justify-between mb-4">
                <div class="{{ $base }} h-5 w-36"></div>
                <div class="flex gap-2">
                    <div class="{{ $base }} h-8 w-16"></div>
                    <div class="{{ $base }} h-8 w-16"></div>
                </div>
            </div>
            <div class="{{ $base }} h-64 w-full"></div>
        </div>
    @elseif($type === 'form')
        <div class="bg-white rounded-2xl border border-surface-200/60 shadow-sm p-6 {{ $i > 0 ? 'mt-5' : '' }}">
            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><div class="{{ $base }} h-4 w-16 mb-2"></div><div class="{{ $base }} h-10 w-full"></div></div>
                    <div><div class="{{ $base }} h-4 w-16 mb-2"></div><div class="{{ $base }} h-10 w-full"></div></div>
                </div>
                <div><div class="{{ $base }} h-4 w-16 mb-2"></div><div class="{{ $base }} h-10 w-full"></div></div>
                <div><div class="{{ $base }} h-4 w-16 mb-2"></div><div class="{{ $base }} h-24 w-full"></div></div>
            </div>
        </div>
    @endif
@endfor
