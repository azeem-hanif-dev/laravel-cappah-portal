@extends('components.layouts.app')

@section('content')
    @section('title', 'Projects')

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-surface-900">Projects</h1>
            <p class="text-sm text-surface-500 mt-1">Manage and track all manufacturing projects</p>
        </div>
        <div class="flex items-center gap-3">
            <x-button variant="primary" size="sm" icon="plus" href="{{ route('projects.create') }}">
                New Project
            </x-button>
        </div>
    </div>

    <!-- Quick Stats Row -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-5 mb-6">
        <x-stat-card title="Total Projects" value="{{ $stats['total'] ?? 0 }}" icon="briefcase" color="primary" />
        <x-stat-card title="In Progress" value="{{ $stats['inprogress'] ?? 0 }}" icon="clock" color="primary" />
        <x-stat-card title="Completed" value="{{ $stats['completed'] ?? 0 }}" icon="check-circle" color="success" />
        <x-stat-card title="Canceled" value="{{ $stats['canceled'] ?? 0 }}" icon="alert-triangle" color="danger" />
    </div>

    <!-- Projects Table -->
    <x-card padding="p-0" class="overflow-hidden">
        @if(empty($projects))
            <x-empty-state title="No Projects Found" message="No projects have been created yet. Get started by creating your first project." />
        @else
            <x-data-table
                :headers="[
                    'name' => 'Project Name',
                    'client' => 'Project Code',
                    'status' => 'Status',
                    'deadline' => 'Deadline',
                ]"
                :rows="
                    collect($projects)->map(function($p) {
                        return [
                            'name' => $p['sub_acc_id'] ?? ('Project #' . ($p['project_id'] ?? 'N/A')),
                            'client' => $p['client_name'] ?? ($p['sub_account_code_desc'] ?? ($p['sub_acc_id'] ?? 'N/A')),
                            'status' => ucfirst(strtolower($p['status'] ?? 'Created')),
                            'deadline' => $p['due_date'] ?? $p['start_date'] ?? 'N/A',
                        ];
                    })->toArray()
                "
            />
        @endif
    </x-card>

@endsection
