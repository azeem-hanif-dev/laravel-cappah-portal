@extends('components.layouts.app')

@section('title', 'Work Order Detail')

@section('content')
@php
    $workOrder = $workOrder ?? null;
    $project = $project ?? null;
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('projects.show', $project['project_id'] ?? 0) }}" class="text-surface-400 hover:text-primary-500 transition-colors">{{ $project['sub_acc_id'] ?? 'Project' }}</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('projects.workorders') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Work Orders</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">{{ $workOrder['wo_number'] ?? 'WO Detail' }}</span>
</div>

<div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 mb-6">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-warning-400 to-warning-600 flex items-center justify-center shadow-lg shadow-warning-500/20">
            <x-icons.icon name="clipboard-list" class="w-6 h-6 text-white" />
        </div>
        <div>
            <h1 class="text-2xl font-bold text-surface-900">{{ $workOrder['wo_number'] ?? 'Work Order' }}</h1>
            <div class="flex items-center gap-2 mt-1">
                @php
                    $woStatus = strtolower($workOrder['status'] ?? 'pending');
                    $woVariant = match($woStatus) {
                        'completed', 'closed', 'approved' => 'success',
                        'in progress', 'inprocess' => 'primary',
                        'canceled', 'rejected' => 'danger',
                        default => 'warning'
                    };
                @endphp
                <x-badge variant="{{ $woVariant }}" dot>{{ ucfirst($workOrder['status'] ?? 'Pending') }}</x-badge>
                <span class="text-sm text-surface-400">#{{ $workOrder['wo_id'] ?? 'N/A' }}</span>
            </div>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <x-button variant="success" size="sm" icon="check-circle">Approve</x-button>
        <x-button variant="danger" size="sm" icon="x-circle">Cancel</x-button>
        <x-button variant="primary" size="sm" icon="check">Close</x-button>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <x-card>
            <x-slot name="header">Work Order Details</x-slot>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Subject</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $workOrder['subject'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Date</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $workOrder['wo_date'] ?? $workOrder['created_at'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Time</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $workOrder['wo_time'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">By Employee</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $workOrder['by_employee'] ?? $workOrder['created_by'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">To Employee</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $workOrder['to_employee'] ?? $workOrder['assigned_to'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Status</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ ucfirst($workOrder['status'] ?? 'N/A') }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Description</dt>
                    <dd class="text-sm text-surface-600 mt-1">{{ $workOrder['description'] ?? 'No description provided.' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Remarks</dt>
                    <dd class="text-sm text-surface-600 mt-1">{{ $workOrder['remarks'] ?? 'No remarks.' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Closing Remarks</dt>
                    <dd class="text-sm text-surface-600 mt-1">{{ $workOrder['closing_remarks'] ?? 'Not yet closed.' }}</dd>
                </div>
            </dl>
        </x-card>
    </div>

    <div class="space-y-6">
        <x-card>
            <x-slot name="header">Project Reference</x-slot>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <dt class="text-surface-500">Project</dt>
                    <dd class="font-semibold text-surface-800">{{ $project['sub_acc_id'] ?? 'N/A' }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-surface-500">Department</dt>
                    <dd class="font-semibold text-surface-800">{{ $project['department_name'] ?? 'N/A' }}</dd>
                </div>
            </dl>
        </x-card>

        @if(!empty($workOrder['image']))
            <x-card>
                <x-slot name="header">Attached Image</x-slot>
                <div class="rounded-xl overflow-hidden">
                    <img src="{{ $workOrder['image'] }}" alt="Work Order Image" class="w-full h-auto rounded-lg" />
                </div>
            </x-card>
        @endif

        <x-card>
            <x-slot name="header">Actions</x-slot>
            <div class="space-y-2">
                <x-button variant="success" size="sm" icon="check-circle" class="w-full justify-start">Approve</x-button>
                <x-button variant="danger" size="sm" icon="x-circle" class="w-full justify-start">Cancel</x-button>
                <x-button variant="primary" size="sm" icon="check" class="w-full justify-start">Close</x-button>
                <x-button variant="outline" size="sm" icon="edit" class="w-full justify-start">Edit</x-button>
            </div>
        </x-card>
    </div>
</div>

@endsection
