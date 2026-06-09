@extends('components.layouts.app')

@section('title', 'Machines')

@section('content')

@php
    $machines = $machines ?? [];
    $stats = $stats ?? ['total' => 0, 'running' => 0, 'maintenance' => 0, 'offline' => 0];
    $departments = $departments ?? [];
    $selectedDepartment = request()->input('department', '');
@endphp

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Machines</h1>
        <p class="text-sm text-surface-500 mt-1">Monitor and manage all manufacturing machines</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus" href="{{ route('machines.create') }}">Add Machine</x-button>
</div>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-5 mb-6">
    <x-stat-card title="Total Machines" value="{{ $stats['total'] ?? 0 }}" icon="cpu" color="primary" />
    <x-stat-card title="Running" value="{{ $stats['running'] ?? 0 }}" icon="check-circle" color="success" />
    <x-stat-card title="Maintenance" value="{{ $stats['maintenance'] ?? 0 }}" icon="tool" color="warning" />
    <x-stat-card title="Offline" value="{{ $stats['offline'] ?? 0 }}" icon="alert-circle" color="danger" />
</div>

@if(!empty($departments))
<div class="mb-5">
    <form method="GET" action="{{ route('machines.index') }}" class="flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-64">
            <label class="block text-xs font-medium text-surface-400 uppercase tracking-wider mb-1.5">Department</label>
            <select name="department" class="w-full px-3 py-2.5 text-sm bg-white border border-surface-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-300 transition-all" onchange="this.form.submit()">
                <option value="">All Departments</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept['dept_id'] ?? '' }}" {{ $selectedDepartment === ($dept['dept_id'] ?? '') ? 'selected' : '' }}>
                        {{ $dept['dept_desc'] ?? 'N/A' }}
                    </option>
                @endforeach
            </select>
        </div>
        @if($selectedDepartment !== '')
            <a href="{{ route('machines.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-sm font-medium text-surface-600 hover:text-surface-800 hover:bg-surface-100 rounded-xl transition-colors">
                Clear Filter
            </a>
        @endif
    </form>
</div>
@endif

<x-card padding="p-0" class="overflow-hidden">
    @if(empty($machines))
        <x-empty-state
            title="No Machines Found"
            description="No machines have been registered yet. Start by adding your first machine."
            icon="cpu"
            :actionUrl="route('machines.create')"
            actionLabel="Add Machine"
        />
    @else
        <x-data-table
            :headers="[
                'name' => 'Machine Name',
                'description' => 'Description',
                'department' => 'Department',
                'type' => 'Type',
                'status' => 'Status',
            ]"
            :rows="
                collect($machines)->map(function($m) {
                    $statusLabel = match($m['status'] ?? '') {
                        'A' => 'Active',
                        'M' => 'Maintenance',
                        'I' => 'Inactive',
                        default => 'Unknown',
                    };
                    return [
                        'name' => $m['value_set_value'] ?? ('Machine #' . ($m['value_id'] ?? 'N/A')),
                        'description' => $m['value_set_description'] ?? 'N/A',
                        'department' => $m['department_name'] ?? ($m['dept_desc'] ?? 'Unassigned'),
                        'type' => $m['segment1'] ?? 'Standard',
                        'status' => $statusLabel,
                    ];
                })->toArray()
            "
        />
    @endif
</x-card>

@endsection
