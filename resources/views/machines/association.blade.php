@extends('components.layouts.app')

@section('title', 'Machine Associations')

@section('content')
@php
    $associations = $associations ?? [];
    $departments = $departments ?? [];
    $machines = $machines ?? [];
    $selectedDept = $selectedDept ?? '';
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('machines.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Machines</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Associations</span>
</div>

<div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Department-Machine Associations</h1>
        <p class="text-sm text-surface-500 mt-1">Manage machine assignments to departments</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus" @click="$refs.addAssocModal.open = true">Add New</x-button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
    <x-stat-card title="Total Machines" :value="count($associations)" icon="cpu" color="primary" />
    <x-stat-card title="Departments" :value="count($departments)" icon="grid" color="info" />
    <x-stat-card title="Active" :value="collect($associations)->where('status', 'UP')->count()" icon="check-circle" color="success" />
    <x-stat-card title="Down" :value="collect($associations)->where('status', 'DOWN')->count()" icon="x-circle" color="danger" />
</div>

<div class="mb-6">
    <x-card>
        <form method="GET" action="{{ route('machines.association') }}" class="flex flex-col sm:flex-row items-end gap-4">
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
            <x-button variant="primary" size="sm" type="submit" icon="filter">Filter</x-button>
        </form>
    </x-card>
</div>

<x-card padding="p-0" class="overflow-hidden">
    <x-data-table
        :headers="[
            'sr' => 'SR#',
            'department' => 'Department',
            'machine' => 'Machine',
            'capacity' => 'Capacity',
        ]"
        :rows="collect($associations)->map(function($a, $i) {
            return [
                'sr' => $i + 1,
                'department' => $a['department_name'] ?? $a['dept_name'] ?? 'N/A',
                'machine' => $a['machine_name'] ?? $a['name'] ?? 'N/A',
                'capacity' => $a['capacity'] ?? 'N/A',
            ];
        })->toArray()"
    />
</x-card>

<x-modal id="addAssocModal" title="Add New Association" size="lg" x-ref="addAssocModal">
    <form method="POST" action="{{ route('machines.association.store') }}" class="space-y-4">
        @csrf
        <x-form-input label="Department" name="department_id" type="select" required>
            <option value="">Select Department</option>
            @foreach($departments as $dept)
                <option value="{{ $dept['id'] ?? $dept['department_id'] ?? '' }}">{{ $dept['name'] ?? $dept['department_name'] ?? '' }}</option>
            @endforeach
        </x-form-input>
        <x-form-input label="Machine" name="machine_id" type="select" required>
            <option value="">Select Machine</option>
            @foreach($machines as $m)
                <option value="{{ $m['machine_id'] ?? $m['id'] ?? '' }}">{{ $m['name'] ?? $m['machine_name'] ?? '' }}</option>
            @endforeach
        </x-form-input>
        <x-form-input label="Capacity" name="capacity" placeholder="Enter capacity" required />
        <x-form-input label="Image" name="image" type="file" helper="Upload machine image (optional)" />
        <x-form-input label="Description" name="description" type="textarea" placeholder="Enter description (optional)" />
        <div class="flex justify-end gap-3 pt-2">
            <x-button variant="outline" size="sm" type="button" @click="$refs.addAssocModal.open = false">Cancel</x-button>
            <x-button variant="primary" size="sm" type="submit" icon="plus">Add Association</x-button>
        </div>
    </form>
</x-modal>

@endsection
