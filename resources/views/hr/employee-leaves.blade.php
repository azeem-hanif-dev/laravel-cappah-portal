@extends('components.layouts.app')

@section('title', 'Employee Leaves')

@section('content')
@php
    $employee = $employee ?? [];
    $leaves = $leaves ?? [];
    $availed = $availed ?? collect($leaves)->sum('days') ?? 0;
    $remaining = $remaining ?? max(0, ($employee['leave_balance'] ?? 20) - $availed);
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('hr.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">HR</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('hr.employees') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Employees</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">{{ $employee['full_name'] ?? $employee['name'] ?? 'Employee' }} - Leaves</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Leave Records</h1>
        <p class="text-sm text-surface-500 mt-1">{{ $employee['full_name'] ?? $employee['name'] ?? 'Employee' }}</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus">Request Leave</x-button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
    <x-stat-card title="Total Balance" :value="$employee['leave_balance'] ?? 20" icon="calendar" color="primary" />
    <x-stat-card title="Availed" :value="$availed" icon="check-circle" color="warning" />
    <x-stat-card title="Remaining" :value="$remaining" icon="clock" color="success" />
    <x-stat-card title="Pending" :value="collect($leaves)->where('status', 'Pending')->count()" icon="alert-circle" color="info" />
</div>

<x-card padding="p-0" class="overflow-hidden">
    <x-data-table
        :headers="[
            'type' => 'Leave Type',
            'from_date' => 'From',
            'to_date' => 'To',
            'days' => 'Days',
            'status' => 'Status',
            'reason' => 'Reason',
        ]"
        :rows="collect($leaves)->map(function($l) {
            return [
                'type' => $l['leave_type'] ?? $l['type'] ?? 'N/A',
                'from_date' => $l['from_date'] ?? $l['from'] ?? 'N/A',
                'to_date' => $l['to_date'] ?? $l['to'] ?? 'N/A',
                'days' => $l['days'] ?? '0',
                'status' => $l['status'] ?? 'Pending',
                'reason' => $l['reason'] ?? '—',
            ];
        })->toArray()"
    />
</x-card>

@if(empty($leaves))
    <div class="mt-6">
        <x-empty-state icon="calendar" title="No leave records" description="No leave records found for this employee." />
    </div>
@endif

@endsection
