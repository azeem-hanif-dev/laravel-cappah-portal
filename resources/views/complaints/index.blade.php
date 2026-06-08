@extends('components.layouts.app')

@section('content')
    @section('title', 'Complaints')

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-surface-900">Complaints</h1>
            <p class="text-sm text-surface-500 mt-1">Track and manage customer complaints</p>
        </div>
        <x-button variant="primary" size="sm" icon="plus" href="{{ route('complaints.create') }}">New Complaint</x-button>
    </div>

    @if(($stats['open'] ?? 0) > 0)
        <x-alert type="warning" class="mb-6">
            <x-slot name="title">{{ $stats['open'] }} Open Complaints</x-slot>
            You have complaints requiring immediate attention.
        </x-alert>
    @endif

    <x-card padding="p-0">
        @if(empty($complaints))
            <x-empty-state title="No Complaints" message="No complaints have been registered yet." />
        @else
            <x-data-table
                :headers="[
                    'id' => 'ID',
                    'subject' => 'Subject',
                    'customer' => 'Reported By',
                    'priority' => 'Type',
                    'status' => 'Status',
                    'date' => 'Date',
                ]"
                :rows="
                    collect($complaints)->map(function($c) {
                        return [
                            'id' => 'CMP-' . ($c['complaint_id'] ?? 'N/A'),
                            'subject' => substr($c['complaint_desc'] ?? 'No description', 0, 40),
                            'customer' => $c['complaint_by_name'] ?? ('User #' . ($c['complaint_by'] ?? 'N/A')),
                            'priority' => $c['complaint_type_name'] ?? 'General',
                            'status' => ucfirst(strtolower($c['complaint_status'] ?? 'Created')),
                            'date' => isset($c['complaint_date']) ? substr($c['complaint_date'], 0, 10) : 'N/A',
                        ];
                    })->toArray()
                "
            />
        @endif
    </x-card>

@endsection
