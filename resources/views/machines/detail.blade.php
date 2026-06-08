@extends('components.layouts.app')

@section('title', 'Machine Detail')

@section('content')
@php
    $machine = $machine ?? null;
    $lastMaintenance = $lastMaintenance ?? null;
    $activeTab = $activeTab ?? 'overview';
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('machines.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Machines</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">{{ $machine['name'] ?? $machine['machine_name'] ?? 'Machine Detail' }}</span>
</div>

<div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 mb-6">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center shadow-lg shadow-primary-500/20">
            <x-icons.icon name="cpu" class="w-6 h-6 text-white" />
        </div>
        <div>
            <h1 class="text-2xl font-bold text-surface-900">{{ $machine['name'] ?? $machine['machine_name'] ?? 'Machine Detail' }}</h1>
            <div class="flex items-center gap-2 mt-1">
                @php
                    $machStatus = strtolower($machine['status'] ?? 'up');
                    $machVariant = $machStatus === 'up' || $machStatus === 'running' ? 'success' : ($machStatus === 'down' ? 'danger' : 'warning');
                @endphp
                <x-badge variant="{{ $machVariant }}" dot>{{ strtoupper($machine['status'] ?? 'UP') }}</x-badge>
                <span class="text-sm text-surface-400">{{ $machine['department_name'] ?? $machine['dept_name'] ?? '' }}</span>
            </div>
        </div>
    </div>
    <x-button variant="primary" size="sm" icon="edit">Edit Machine</x-button>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        @if(!empty($machine['image']))
            <x-card>
                <x-slot name="header">Machine Image</x-slot>
                <div class="rounded-xl overflow-hidden bg-surface-100 flex items-center justify-center">
                    @if(is_string($machine['image']) && strlen($machine['image']) > 100)
                        <img src="data:image/jpeg;base64,{{ $machine['image'] }}" alt="{{ $machine['name'] ?? 'Machine' }}" class="w-full max-h-80 object-contain" />
                    @else
                        <img src="{{ $machine['image'] }}" alt="{{ $machine['name'] ?? 'Machine' }}" class="w-full max-h-80 object-contain" />
                    @endif
                </div>
            </x-card>
        @endif

        <x-card>
            <x-slot name="header">Machine Information</x-slot>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Name</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $machine['name'] ?? $machine['machine_name'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Department</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $machine['department_name'] ?? $machine['dept_name'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Capacity</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $machine['capacity'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Status</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ strtoupper($machine['status'] ?? 'UP') }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Description</dt>
                    <dd class="text-sm text-surface-600 mt-1">{{ $machine['description'] ?? 'No description provided.' }}</dd>
                </div>
            </dl>
        </x-card>

        @if($lastMaintenance)
            <x-card>
                <x-slot name="header">Last Maintenance</x-slot>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Date</dt>
                        <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $lastMaintenance['maintenance_date'] ?? $lastMaintenance['date'] ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Type</dt>
                        <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $lastMaintenance['fault_type'] ?? $lastMaintenance['type'] ?? 'N/A' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Remarks</dt>
                        <dd class="text-sm text-surface-600 mt-1">{{ $lastMaintenance['remarks'] ?? 'No remarks.' }}</dd>
                    </div>
                </dl>
            </x-card>
        @endif
    </div>

    <div class="space-y-2">
        <div class="bg-white rounded-2xl border border-surface-200/60 shadow-sm p-1.5 space-y-0.5">
            @php
                $tabs = [
                    'overview' => ['label' => 'Overview', 'icon' => 'eye'],
                    'update' => ['label' => 'Update', 'icon' => 'edit'],
                    'maintenance' => ['label' => 'Maintenance', 'icon' => 'tool'],
                    'mold' => ['label' => 'Mold', 'icon' => 'box'],
                    'products' => ['label' => 'Products', 'icon' => 'package'],
                ];
            @endphp
            @foreach($tabs as $tab => $data)
                <a href="{{ route('machines.show', $machine['machine_id'] ?? 0) }}?tab={{ $tab }}"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium transition-all duration-200 {{ $activeTab === $tab ? 'bg-primary-600 text-white shadow-sm shadow-primary-500/20' : 'text-surface-600 hover:bg-surface-50 hover:text-surface-800' }}">
                    <x-icons.icon name="{{ $data['icon'] }}" class="w-4 h-4" />
                    <span>{{ $data['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
</div>

@endsection
