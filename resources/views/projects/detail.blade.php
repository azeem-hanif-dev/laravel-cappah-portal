@extends('components.layouts.app')

@section('title', 'Project Dashboard')

@section('content')
@php
    $project = $project ?? null;
    $stats = $stats ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('projects.show', $project['project_id'] ?? 0) }}" class="text-surface-400 hover:text-primary-500 transition-colors">{{ $project['sub_acc_id'] ?? 'Project' }}</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Dashboard</span>
</div>

<div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 mb-6">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center shadow-lg shadow-primary-500/20">
            <x-icons.icon name="briefcase" class="w-6 h-6 text-white" />
        </div>
        <div>
            <h1 class="text-2xl font-bold text-surface-900">{{ $project['sub_acc_id'] ?? 'Project Dashboard' }}</h1>
            <div class="flex items-center gap-2 mt-1">
                @php
                    $status = strtolower($project['status'] ?? 'created');
                    $statusVariant = match($status) {
                        'completed' => 'success',
                        'inprocess' => 'primary',
                        'canceled' => 'danger',
                        default => 'warning'
                    };
                @endphp
                <x-badge variant="{{ $statusVariant }}" dot>{{ ucfirst($status) }}</x-badge>
                <span class="text-sm text-surface-400">{{ $project['project_id'] ?? 'N/A' }}</span>
            </div>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <x-button variant="outline" size="sm" icon="edit" href="{{ route('projects.edit', $project['project_id'] ?? 0) }}">Edit</x-button>
        <x-button variant="primary" size="sm" icon="download">Export</x-button>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <x-stat-card
        title="Dept Total Hours"
        value="{{ $stats['dept_total_hours'] ?? 0 }}"
        icon="clock"
        color="primary"
    />
    <x-stat-card
        title="Today Available Hours"
        value="{{ $stats['today_available_hours'] ?? 0 }}"
        icon="user-check"
        color="success"
    />
    <x-stat-card
        title="Today Consumed Hours"
        value="{{ $stats['today_consumed_hours'] ?? 0 }}"
        icon="activity"
        color="warning"
    />
    <x-stat-card
        title="Labor Cost"
        value="Rs. {{ number_format($stats['labor_cost'] ?? 0) }}"
        icon="briefcase"
        color="indigo"
    />
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <x-card>
            <x-slot name="header">Project Information</x-slot>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Department</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $project['department_name'] ?? $project['dept_name'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Start Date</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $project['start_date'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">End Date</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $project['end_date'] ?? $project['due_date'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Target Hours</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $project['target_hours'] ?? 'N/A' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Remarks</dt>
                    <dd class="text-sm text-surface-600 mt-1">{{ $project['remarks'] ?? 'No remarks provided.' }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card>
            <x-slot name="header">Employee Assignments</x-slot>
            @if(!empty($project['employees']))
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($project['employees'] as $emp)
                        <div class="flex items-center gap-3 p-3 bg-surface-50 rounded-xl">
                            <div class="w-10 h-10 rounded-xl bg-primary-100 text-primary-600 flex items-center justify-center text-sm font-bold shrink-0">
                                {{ strtoupper(substr($emp['name'] ?? $emp['employee_name'] ?? '?', 0, 2)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-surface-800 truncate">{{ $emp['name'] ?? $emp['employee_name'] ?? 'N/A' }}</p>
                                <p class="text-xs text-surface-400">{{ $emp['designation'] ?? $emp['role'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state icon="users" title="No employees assigned" description="No employees have been assigned to this project yet." />
            @endif
        </x-card>
    </div>

    <div class="space-y-6">
        <x-card>
            <x-slot name="header">Supervisor</x-slot>
            @php $supervisor = $project['supervisor'] ?? $project['supervisor_name'] ?? null; @endphp
            @if($supervisor)
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-400 to-indigo-600 flex items-center justify-center shadow-lg shadow-indigo-500/20">
                        <span class="text-lg font-bold text-white">{{ strtoupper(substr($supervisor, 0, 1)) }}</span>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-surface-800">{{ $supervisor }}</p>
                        <p class="text-xs text-surface-400">Project Supervisor</p>
                    </div>
                </div>
            @else
                <p class="text-sm text-surface-400">No supervisor assigned.</p>
            @endif
        </x-card>

        <x-card>
            <x-slot name="header">Project Code</x-slot>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <dt class="text-surface-500">Code</dt>
                    <dd class="font-semibold text-surface-800">{{ $project['sub_account_code_desc'] ?? $project['sub_acc_id'] ?? 'N/A' }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-surface-500">Type</dt>
                    <dd class="font-semibold text-surface-800">{{ $project['project_type'] ?? ($project['main_id'] ? 'Sub Project' : 'Main Project') }}</dd>
                </div>
            </dl>
        </x-card>

        <x-card>
            <x-slot name="header">Quick Actions</x-slot>
            <div class="space-y-2">
                <x-button variant="outline" size="sm" icon="list" class="w-full justify-start" onclick="window.location='{{ route('projects.sub-items', $project['project_id'] ?? 0) }}'">Sub Items</x-button>
                <x-button variant="outline" size="sm" icon="message-square" class="w-full justify-start" onclick="window.location='{{ route('projects.comments', $project['project_id'] ?? 0) }}'">Comments</x-button>
                <x-button variant="outline" size="sm" icon="tool" class="w-full justify-start" onclick="window.location='{{ route('projects.calculations', $project['project_id'] ?? 0) }}'">Calculations</x-button>
                <x-button variant="outline" size="sm" icon="package" class="w-full justify-start" onclick="window.location='{{ route('projects.material', $project['project_id'] ?? 0) }}'">Material</x-button>
                <x-button variant="outline" size="sm" icon="shopping-cart" class="w-full justify-start" onclick="window.location='{{ route('projects.purchase', $project['project_id'] ?? 0) }}'">Purchase Indents</x-button>
            </div>
        </x-card>
    </div>
</div>

@endsection
