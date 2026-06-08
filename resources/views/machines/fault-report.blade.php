@extends('components.layouts.app')

@section('title', 'Machine Fault Report')

@section('content')
@php
    $departments = $departments ?? [];
    $machines = $machines ?? [];
    $faultHistory = $faultHistory ?? [];
    $selectedDept = $selectedDept ?? '';
    $selectedMachine = $selectedMachine ?? '';
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('machines.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Machines</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Fault Report</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Machine Fault Report</h1>
        <p class="text-sm text-surface-500 mt-1">View fault history for all machines</p>
    </div>
    <x-button variant="primary" size="sm" icon="download">Export Report</x-button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
    <x-stat-card title="Total Faults" :value="count($faultHistory)" icon="alert-triangle" color="danger" />
    <x-stat-card title="Total Downtime (min)" :value="collect($faultHistory)->sum('downtime_minutes')" icon="clock" color="warning" />
    <x-stat-card title="Avg Downtime (min)" :value="count($faultHistory) > 0 ? round(collect($faultHistory)->avg('downtime_minutes'), 1) : 0" icon="bar-chart-2" color="info" />
</div>

<div class="mb-6">
    <x-card>
        <form method="GET" action="{{ route('machines.fault-report') }}" class="flex flex-col sm:flex-row items-end gap-4">
            <div class="flex-1 w-full sm:w-auto">
                <x-form-input label="Department" name="department" type="select">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept['id'] ?? $dept['department_id'] ?? '' }}" {{ $selectedDept == ($dept['id'] ?? $dept['department_id'] ?? '') ? 'selected' : '' }}>
                            {{ $dept['name'] ?? $dept['department_name'] ?? '' }}
                        </option>
                    @endforeach
                </x-form-input>
            </div>
            <div class="flex-1 w-full sm:w-auto">
                <x-form-input label="Machine" name="machine" type="select">
                    <option value="">All Machines</option>
                    @foreach($machines as $m)
                        <option value="{{ $m['machine_id'] ?? $m['id'] ?? '' }}" {{ $selectedMachine == ($m['machine_id'] ?? $m['id'] ?? '') ? 'selected' : '' }}>
                            {{ $m['name'] ?? $m['machine_name'] ?? '' }}
                        </option>
                    @endforeach
                </x-form-input>
            </div>
            <x-button variant="primary" size="sm" type="submit" icon="filter">Filter</x-button>
        </form>
    </x-card>
</div>

<x-card padding="p-0" class="overflow-hidden">
    <x-data-table
        :headers="[
            'machine' => 'Machine',
            'department' => 'Department',
            'fault_type' => 'Fault Type',
            'fault_date' => 'Fault Date',
            'downtime_minutes' => 'Downtime (min)',
            'status' => 'Status',
            'remarks' => 'Remarks',
        ]"
        :rows="collect($faultHistory)->map(function($f) {
            return [
                'machine' => $f['machine_name'] ?? $f['name'] ?? 'N/A',
                'department' => $f['department_name'] ?? $f['dept_name'] ?? 'N/A',
                'fault_type' => $f['fault_type'] ?? 'N/A',
                'fault_date' => $f['fault_date'] ?? 'N/A',
                'downtime_minutes' => $f['downtime_minutes'] ?? '0',
                'status' => $f['machine_status'] ?? $f['status'] ?? 'N/A',
                'remarks' => $f['remarks'] ?? '—',
            ];
        })->toArray()"
    />
</x-card>

@if(empty($faultHistory))
    <div class="mt-6">
        <x-empty-state icon="shield" title="No fault records found" description="No machine faults have been recorded yet." />
    </div>
@endif

@endsection
