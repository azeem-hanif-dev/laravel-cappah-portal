@extends('components.layouts.app')

@section('title', 'Complaints')

@section('content')

@php
    $complaints = $complaints ?? [];
    $stats = $stats ?? ['total' => 0, 'open' => 0, 'resolved' => 0];
    $departments = $departments ?? [];
    $selectedStatus = request()->input('status', '');
    $selectedDepartment = request()->input('department', '');
@endphp

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Complaints</h1>
        <p class="text-sm text-surface-500 mt-1">Track and manage customer complaints</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus" href="{{ route('complaints.create') }}">New Complaint</x-button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
    <x-stat-card title="Total Complaints" value="{{ $stats['total'] ?? 0 }}" icon="message-square" color="primary" />
    <x-stat-card title="Open" value="{{ $stats['open'] ?? 0 }}" icon="alert-circle" color="warning" />
    <x-stat-card title="Resolved" value="{{ $stats['resolved'] ?? 0 }}" icon="check-circle" color="success" />
</div>

@if(($stats['open'] ?? 0) > 0)
    <x-alert type="warning" class="mb-6">
        <x-slot name="title">{{ $stats['open'] }} Open Complaints</x-slot>
        You have complaints requiring immediate attention.
    </x-alert>
@endif

<div class="mb-5">
    <form method="GET" action="{{ route('complaints.index') }}" class="flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-44">
            <label class="block text-xs font-medium text-surface-400 uppercase tracking-wider mb-1.5">Status</label>
            <select name="status" class="w-full px-3 py-2.5 text-sm bg-white border border-surface-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-300 transition-all" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="CREATED" {{ $selectedStatus === 'CREATED' ? 'selected' : '' }}>Created</option>
                <option value="APPROVED" {{ $selectedStatus === 'APPROVED' ? 'selected' : '' }}>Approved</option>
                <option value="CANCELED" {{ $selectedStatus === 'CANCELED' ? 'selected' : '' }}>Canceled</option>
                <option value="CLOSED" {{ $selectedStatus === 'CLOSED' ? 'selected' : '' }}>Closed</option>
            </select>
        </div>

        @if(!empty($departments))
        <div class="w-full sm:w-56">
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
        @endif

        @if($selectedStatus !== '' || $selectedDepartment !== '')
            <a href="{{ route('complaints.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-sm font-medium text-surface-600 hover:text-surface-800 hover:bg-surface-100 rounded-xl transition-colors">
                Clear Filters
            </a>
        @endif
    </form>
</div>

<x-card padding="p-0" class="overflow-hidden">
    @if(empty($complaints))
        <x-empty-state
            title="No Complaints"
            description="No complaints have been registered yet."
            icon="message-square"
            :actionUrl="route('complaints.create')"
            actionLabel="New Complaint"
        />
    @else
        <x-data-table
            :headers="[
                'id' => 'ID',
                'subject' => 'Subject',
                'customer' => 'Reported By',
                'type' => 'Type',
                'status' => 'Status',
                'date' => 'Date',
            ]"
            :rows="
                collect($complaints)->map(function($c) {
                    return [
                        'id' => 'CMP-' . ($c['complaint_id'] ?? 'N/A'),
                        'subject' => substr($c['complaint_desc'] ?? 'No description', 0, 50),
                        'customer' => $c['complaint_by_name'] ?? ('User #' . ($c['complaint_by'] ?? 'N/A')),
                        'type' => $c['complaint_type_name'] ?? 'General',
                        'status' => ucfirst(strtolower($c['complaint_status'] ?? 'Created')),
                        'date' => isset($c['complaint_date']) ? substr($c['complaint_date'], 0, 10) : 'N/A',
                    ];
                })->toArray()
            "
        />
    @endif
</x-card>

@endsection
