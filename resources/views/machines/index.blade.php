@extends('components.layouts.app')

@section('content')
    @section('title', 'Machines')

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

    <x-card padding="p-0" class="overflow-hidden">
        @if(empty($machines))
            <x-empty-state title="No Machines Found" message="No machines have been registered yet." />
        @else
            <x-data-table
                :headers="[
                    'name' => 'Machine Name',
                    'type' => 'Type',
                    'department' => 'Department',
                    'status' => 'Status',
                ]"
                :rows="
                    collect($machines)->map(function($m) {
                        return [
                            'name' => $m['value_set_value'] ?? ('Machine #' . ($m['value_id'] ?? 'N/A')),
                            'type' => $m['segment1'] ?? 'Standard',
                            'department' => $m['department_name'] ?? ($m['dept_desc'] ?? 'Unassigned'),
                            'status' => ($m['status'] ?? '') === 'A' ? 'Active' : (($m['status'] ?? '') === 'M' ? 'Maintenance' : 'Inactive'),
                        ];
                    })->toArray()
                "
            />
        @endif
    </x-card>

@endsection
