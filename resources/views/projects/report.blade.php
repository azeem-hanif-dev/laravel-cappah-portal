@extends('components.layouts.app')

@section('title', 'Department Project Report')

@section('content')
@php
    $departments = $departments ?? [];
    $projects = $projects ?? [];
    $selectedDept = $selectedDept ?? '';
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Report</span>
</div>

<div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Department Project Report</h1>
        <p class="text-sm text-surface-500 mt-1">View all main and sub projects by department</p>
    </div>
    <div class="flex items-center gap-3">
        <x-button variant="outline" size="sm" icon="printer" onclick="window.print()">Print Report</x-button>
    </div>
</div>

<div class="mb-6">
    <x-card>
        <form method="GET" action="{{ route('projects.report') }}" class="flex flex-col sm:flex-row items-end gap-4">
            <div class="flex-1 w-full sm:w-auto">
                <x-form-input label="Department" name="department" type="select" required>
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept['id'] ?? $dept['department_id'] ?? '' }}" {{ $selectedDept == ($dept['id'] ?? $dept['department_id'] ?? '') ? 'selected' : '' }}>
                            {{ $dept['name'] ?? $dept['department_name'] ?? '' }}
                        </option>
                    @endforeach
                </x-form-input>
            </div>
            <x-button variant="primary" size="sm" type="submit" icon="search">Filter</x-button>
        </form>
    </x-card>
</div>

<x-card padding="p-0" class="overflow-hidden print:shadow-none print:border-none">
    <x-data-table
        :headers="[
            'type' => 'Type',
            'project_code' => 'Project Code',
            'project_name' => 'Project Name',
            'department' => 'Department',
            'status' => 'Status',
            'start_date' => 'Start Date',
        ]"
        :rows="collect($projects)->map(function($p) {
            return [
                'type' => $p['main_id'] ? 'SUB' : 'MAIN',
                'project_code' => $p['project_id'] ?? $p['sub_acc_id'] ?? 'N/A',
                'project_name' => $p['sub_account_code_desc'] ?? $p['sub_acc_id'] ?? 'N/A',
                'department' => $p['department_name'] ?? $p['dept_name'] ?? 'N/A',
                'status' => ucfirst(strtolower($p['status'] ?? 'created')),
                'start_date' => $p['start_date'] ?? 'N/A',
            ];
        })->toArray()"
    />
</x-card>

@push('styles')
<style>
@media print {
    body { background: white !important; }
    .sidebar, header, footer, .breadcrumb, button { display: none !important; }
    main { margin-left: 0 !important; padding: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #e2e8f0 !important; }
}
</style>
@endpush

@endsection
