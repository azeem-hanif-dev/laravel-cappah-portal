@extends('components.layouts.app')

@section('title', 'Machine Maintenance Form')

@section('content')
@php
    $departments = $departments ?? [];
    $machines = $machines ?? [];
    $faultTypes = $faultTypes ?? ['Routine', 'Repair', 'Inspection', 'Overhaul', 'Emergency'];
    $maintenance = $maintenance ?? null;
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('machines.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Machines</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('machines.maintenance') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Maintenance</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">{{ $maintenance ? 'Edit' : 'New' }} Maintenance</span>
</div>

<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">{{ $maintenance ? 'Edit Maintenance Record' : 'New Maintenance' }}</h1>
        <p class="text-sm text-surface-500 mt-1">Record machine maintenance or fault details</p>
    </div>
</div>

<div class="max-w-2xl">
    <x-card>
        <form method="POST" action="{{ route('machines.maintenance.store') }}" class="space-y-5">
            @csrf

            <div x-data="{ selectedDept: '{{ $maintenance['department_id'] ?? '' }}', machines: @js($machines), filteredMachines: [] }" x-init="filteredMachines = machines.filter(function(m) { return !selectedDept || m.department_id == selectedDept || m.dept_id == selectedDept; })">
                <x-form-input label="Department" name="department_id" type="select" required x-model="selectedDept" @@change="filteredMachines = machines.filter(function(m) { return !selectedDept || m.department_id == selectedDept || m.dept_id == selectedDept; })">
                    <option value="">Select Department</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept['id'] ?? $dept['department_id'] ?? '' }}">{{ $dept['name'] ?? $dept['department_name'] ?? '' }}</option>
                    @endforeach
                </x-form-input>

                <x-form-input label="Machine" name="machine_id" type="select" required>
                    <option value="">Select Machine</option>
                    <template x-for="m in filteredMachines" :key="m.machine_id || m.id">
                        <option :value="m.machine_id || m.id" x-text="m.name || m.machine_name"></option>
                    </template>
                </x-form-input>
            </div>

            <x-form-input label="Machine Status" name="machine_status" type="select" required>
                <option value="UP">UP</option>
                <option value="DOWN">DOWN</option>
            </x-form-input>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-input label="Fault Date" name="fault_date" type="date" :value="$maintenance['fault_date'] ?? date('Y-m-d')" required />
                <x-form-input label="Fault Type" name="fault_type" type="select" required>
                    <option value="">Select Fault Type</option>
                    @foreach($faultTypes as $type)
                        <option value="{{ $type }}" {{ ($maintenance['fault_type'] ?? '') === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </x-form-input>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-input label="Downtime (Minutes)" name="downtime_minutes" type="number" :value="$maintenance['downtime_minutes'] ?? 0" placeholder="0" />
            </div>

            <x-form-input label="Remarks" name="remarks" type="textarea" placeholder="Enter maintenance remarks or details">{{ $maintenance['remarks'] ?? '' }}</x-form-input>

            <div class="flex items-center justify-between pt-2">
                <x-button variant="ghost" size="sm" icon="plus" @click="$refs.faultTypeModal.open = true" type="button">Add New Fault Type</x-button>
                <div class="flex items-center gap-3">
                    <x-button variant="outline" size="sm" type="button" href="{{ route('machines.maintenance') }}">Cancel</x-button>
                    <x-button variant="primary" size="sm" type="submit" icon="tool">{{ $maintenance ? 'Update' : 'Save' }} Maintenance</x-button>
                </div>
            </div>
        </form>
    </x-card>
</div>

<x-modal id="faultTypeModal" title="Add New Fault Type" size="sm" x-ref="faultTypeModal">
    <form method="POST" action="{{ route('machines.fault-type.store') }}" class="space-y-4">
        @csrf
        <x-form-input label="Fault Type Name" name="fault_type_name" placeholder="Enter new fault type" required />
        <div class="flex justify-end gap-3">
            <x-button variant="outline" size="sm" type="button" @click="$refs.faultTypeModal.open = false">Cancel</x-button>
            <x-button variant="primary" size="sm" type="submit" icon="plus">Add Type</x-button>
        </div>
    </form>
</x-modal>

@endsection
