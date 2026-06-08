@extends('components.layouts.app')

@section('title', 'Project Status')

@section('content')
@php
    $project = $project ?? null;
    $statusOptions = ['CREATED' => 'Created', 'INPROCESS' => 'In Process', 'COMPLETED' => 'Completed', 'CANCELED' => 'Canceled'];
    $currentStatus = $project['status'] ?? 'CREATED';
    $performanceRating = $project['performance_rating'] ?? 0;
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('projects.show', $project['project_id'] ?? 0) }}" class="text-surface-400 hover:text-primary-500 transition-colors">{{ $project['sub_acc_id'] ?? 'Project' }}</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Status</span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <x-card>
            <x-slot name="header">Current Status</x-slot>
            <div class="flex flex-col items-center py-4">
                @php
                    $statusVariant = match(strtolower($currentStatus)) {
                        'completed' => 'success',
                        'inprocess' => 'primary',
                        'canceled' => 'danger',
                        default => 'warning'
                    };
                    $statusIcon = match(strtolower($currentStatus)) {
                        'completed' => 'check-circle',
                        'inprocess' => 'activity',
                        'canceled' => 'x-circle',
                        default => 'clock'
                    };
                @endphp
                <div class="w-20 h-20 rounded-full bg-{{ $statusVariant }}-50 flex items-center justify-center mb-4">
                    <x-icons.icon name="{{ $statusIcon }}" class="w-10 h-10 text-{{ $statusVariant }}-500" />
                </div>
                <x-badge variant="{{ $statusVariant }}" size="md" dot>{{ ucfirst($currentStatus) }}</x-badge>
                <p class="text-sm text-surface-500 mt-2">Last Updated: {{ $project['status_updated_at'] ?? $project['updated_at'] ?? 'N/A' }}</p>
            </div>
        </x-card>

        <x-card>
            <x-slot name="header">Change Status</x-slot>
            <form method="POST" action="{{ route('projects.status', $project['project_id'] ?? 0) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <x-form-input label="New Status" name="status" type="select" required>
                    @foreach($statusOptions as $value => $label)
                        <option value="{{ $value }}" {{ strtoupper($currentStatus) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </x-form-input>
                <div class="flex justify-end">
                    <x-button variant="primary" size="sm" type="submit" icon="refresh-cw">Update Status</x-button>
                </div>
            </form>
        </x-card>
    </div>

    <div class="space-y-6">
        <x-card>
            <x-slot name="header">Performance Rating</x-slot>
            <form method="POST" action="{{ route('projects.status', $project['project_id'] ?? 0) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <div class="flex flex-col items-center">
                    <div class="flex items-center gap-1 mb-3" x-data="{ rating: {{ $performanceRating }} }">
                        @for($i = 1; $i <= 5; $i++)
                            <button type="button" @click="rating = {{ $i }}" class="p-1 transition-transform hover:scale-110">
                                <x-icons.icon name="star" class="w-8 h-8" :class="$performanceRating >= $i ? 'text-warning-400' : 'text-surface-200'" />
                            </button>
                        @endfor
                    </div>
                    <p class="text-sm text-surface-500 mb-4">Select a rating (1-5)</p>
                    <input type="hidden" name="performance_rating" x-model="rating" />
                    <x-button variant="primary" size="sm" type="submit" icon="star">Save Rating</x-button>
                </div>
            </form>
        </x-card>

        <x-card>
            <x-slot name="header">Status History</x-slot>
            @php
                $statusFlow = ['CREATED', 'INPROCESS', 'COMPLETED/CANCELED'];
                $currentIdx = array_search(strtoupper($currentStatus), ['CREATED' => 0, 'INPROCESS' => 1, 'COMPLETED' => 2, 'CANCELED' => 2]);
            @endphp
            <div class="relative pl-6 space-y-6 border-l-2 border-surface-100">
                @foreach(['CREATED' => 'Project Created', 'INPROCESS' => 'In Progress', 'COMPLETED' => 'Completed'] as $step => $label)
                    <div class="relative">
                        <div class="absolute -left-[25px] w-3 h-3 rounded-full {{ $loop->index <= $currentIdx ? 'bg-primary-500' : 'bg-surface-300' }} ring-4 ring-white mt-1"></div>
                        <p class="text-sm font-medium {{ $loop->index <= $currentIdx ? 'text-surface-800' : 'text-surface-400' }}">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>
</div>

@endsection
