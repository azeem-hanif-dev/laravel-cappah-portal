@extends('components.layouts.app')

@section('title', 'Project Sub Items')

@section('content')
@php
    $project = $project ?? null;
    $subItems = $subItems ?? [];
    $totalHours = $totalHours ?? 0;
    $laborCost = $laborCost ?? 0;
    $employees = $employees ?? [];
    $machines = $machines ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('projects.show', $project['project_id'] ?? 0) }}" class="text-surface-400 hover:text-primary-500 transition-colors">{{ $project['sub_acc_id'] ?? 'Project' }}</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Sub Items</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Sub Items</h1>
        <p class="text-sm text-surface-500 mt-1">Manage sub-items for {{ $project['sub_acc_id'] ?? 'this project' }}</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus" @click="$refs.addSubItemModal.open = true">Add Sub Item</x-button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
    <x-stat-card title="Total Hours" :value="$totalHours" icon="clock" color="primary" />
    <x-stat-card title="Labor Cost" :value="'Rs. ' . number_format($laborCost)" icon="briefcase" color="success" />
    <x-stat-card title="Total Entries" :value="count($subItems)" icon="list" color="info" />
</div>

<x-card padding="p-0" class="overflow-hidden">
    <x-data-table
        :headers="[
            'employee' => 'Employee',
            'description' => 'Description',
            'total_hours' => 'Total Hours',
            'created_date' => 'Created Date',
        ]"
        :rows="collect($subItems)->map(function($s) {
            return [
                'employee' => $s['employee_name'] ?? $s['employee'] ?? 'N/A',
                'description' => $s['description'] ?? 'N/A',
                'total_hours' => $s['total_hours'] ?? $s['hours'] ?? '0',
                'created_date' => $s['created_at'] ?? $s['creation_date'] ?? 'N/A',
            ];
        })->toArray()"
    />
</x-card>

<div class="mt-6 flex justify-end gap-4 p-6 bg-white rounded-2xl border border-surface-200/60 shadow-sm">
    <div class="text-right">
        <p class="text-sm text-surface-500">Total Hours</p>
        <p class="text-xl font-bold text-surface-900">{{ $totalHours }}</p>
    </div>
    <div class="w-px bg-surface-200"></div>
    <div class="text-right">
        <p class="text-sm text-surface-500">Labor Cost</p>
        <p class="text-xl font-bold text-surface-900">Rs. {{ number_format($laborCost) }}</p>
    </div>
</div>

<x-modal id="addSubItemModal" title="Add Sub Item" size="lg" x-ref="addSubItemModal">
    <form method="POST" action="{{ route('projects.sub-items.store', $project['project_id'] ?? 0) }}" class="space-y-4">
        @csrf
        <x-form-input label="Employee" name="employee_id" type="select" required>
            <option value="">Select Employee</option>
            @foreach($employees as $emp)
                <option value="{{ $emp['employee_id'] ?? $emp['id'] ?? '' }}">{{ $emp['name'] ?? $emp['employee_name'] ?? '' }}</option>
            @endforeach
        </x-form-input>
        <x-form-input label="Description" name="description" type="textarea" placeholder="Enter description" required />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-form-input label="Start Time" name="start_time" type="datetime-local" />
            <x-form-input label="End Time" name="end_time" type="datetime-local" />
        </div>
        <x-form-input label="Machine" name="machine_id" type="select">
            <option value="">Select Machine (optional)</option>
            @foreach($machines as $machine)
                <option value="{{ $machine['machine_id'] ?? $machine['id'] ?? '' }}">{{ $machine['name'] ?? $machine['machine_name'] ?? '' }}</option>
            @endforeach
        </x-form-input>
        <div class="flex justify-end gap-3 pt-2">
            <x-button variant="outline" size="sm" type="button" @click="$refs.addSubItemModal.open = false">Cancel</x-button>
            <x-button variant="primary" size="sm" type="submit" icon="plus">Add Sub Item</x-button>
        </div>
    </form>
</x-modal>

@endsection
