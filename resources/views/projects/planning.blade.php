@extends('components.layouts.app')

@section('title', 'Project Planning')

@section('content')

@php
    $departments = $departments ?? [];
    $selectedDepartment = $selectedDepartment ?? '';
    $deptName = $deptName ?? '';
    $plannings = $plannings ?? [];
@endphp

{{-- Breadcrumb --}}
<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-teal-600 transition-colors">Projects</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    @if($selectedDepartment !== '' && $deptName)
        <a href="{{ route('projects.planning') }}" class="text-surface-400 hover:text-teal-600 transition-colors">Planning</a>
        <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
        <span class="text-surface-700 font-medium">{{ $deptName }}</span>
    @else
        <span class="text-surface-700 font-medium">Planning</span>
    @endif
</div>

{{-- Header --}}
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div class="flex-1">
        <h1 class="text-2xl font-bold text-surface-900">Project Planning</h1>
        <p class="text-sm text-surface-500 mt-1">Manage and track project planning records</p>
    </div>
    <div class="flex items-center gap-3">
        <x-button variant="primary" size="sm" icon="plus" href="{{ route('projects.create') }}">
            Add New Planning
        </x-button>
    </div>
</div>

{{-- Filters Row --}}
<div class="mb-6">
    <form method="GET" action="{{ route('projects.planning') }}" class="flex flex-wrap items-end gap-4">
        <div class="w-full sm:w-64">
            <x-form-input label="Department" name="department" type="select" :value="$selectedDepartment">
                <option value="">All Departments</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept['dept_id'] ?? '' }}" {{ ($selectedDepartment === ($dept['dept_id'] ?? '')) ? 'selected' : '' }}>
                        {{ $dept['dept_desc'] ?? 'N/A' }}
                    </option>
                @endforeach
            </x-form-input>
        </div>
        <div class="flex items-center gap-2">
            <x-button variant="primary" size="sm" type="submit" icon="filter">Filter</x-button>
            @if($selectedDepartment !== '')
                <a href="{{ route('projects.planning') }}" class="inline-flex items-center justify-center gap-2 font-semibold rounded-xl transition-all duration-200 text-sm px-3.5 py-2 text-surface-600 hover:bg-surface-100 hover:text-surface-800">
                    Clear
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Data Table --}}
<x-card padding="p-0" class="overflow-hidden">
    @if(empty($plannings))
        <x-empty-state title="No Planning Records" message="No project planning records found. Create a new project to start planning." />
    @else
        <x-data-table
            :searchable="true"
            :headers="[
                'planning_id' => 'ID',
                'sub_account_code_desc' => 'Project Code',
                'supervisor_id' => 'Supervisor',
                'target_hours' => 'Target Hours',
                'start_date' => 'Start Date',
                'end_date' => 'End Date',
                'remarks' => 'Remarks',
            ]"
            :rows="collect($plannings)->map(function($p) {
                return [
                    'planning_id' => $p['planing_id'] ?? ($p['planning_id'] ?? 'N/A'),
                    'sub_account_code_desc' => $p['sub_account_code_desc'] ?? ($p['sub_acc_id'] ?? 'N/A'),
                    'supervisor_id' => $p['supervisor_id'] ?? ($p['pro_supervisor_id'] ?? 'N/A'),
                    'target_hours' => $p['target_hours'] ?? '0',
                    'start_date' => $p['start_date'] ?? 'N/A',
                    'end_date' => $p['end_date'] ?? ($p['due_date'] ?? 'N/A'),
                    'remarks' => $p['remarks'] ?? '',
                ];
            })->toArray()"
        />
    @endif
</x-card>

{{-- Planning Items (if any) --}}
@if(!empty($plannings))
<div class="mt-6">
    <x-card>
        <x-slot name="header">Planning Records</x-slot>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-surface-200 bg-surface-50/80">
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-surface-500 uppercase tracking-wider">ID</th>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-surface-500 uppercase tracking-wider">Project Code</th>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-surface-500 uppercase tracking-wider">Supervisor</th>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-surface-500 uppercase tracking-wider">Target Hours</th>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-surface-500 uppercase tracking-wider">Start Date</th>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-surface-500 uppercase tracking-wider">End Date</th>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-surface-500 uppercase tracking-wider">Dept</th>
                        <th class="px-4 py-3.5 text-right text-xs font-semibold text-surface-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-100">
                    @foreach($plannings as $p)
                    <tr class="hover:bg-surface-50/60 transition-colors">
                        <td class="px-4 py-3.5 text-surface-700 font-medium">{{ $p['planing_id'] ?? ($p['planning_id'] ?? 'N/A') }}</td>
                        <td class="px-4 py-3.5 text-surface-700">{{ $p['sub_account_code_desc'] ?? ($p['sub_acc_id'] ?? 'N/A') }}</td>
                        <td class="px-4 py-3.5 text-surface-700">{{ $p['pro_supervisor_id'] ?? ($p['supervisor_id'] ?? 'N/A') }}</td>
                        <td class="px-4 py-3.5 text-surface-700">{{ $p['target_hours'] ?? '0' }}</td>
                        <td class="px-4 py-3.5 text-surface-700">{{ $p['start_date'] ?? 'N/A' }}</td>
                        <td class="px-4 py-3.5 text-surface-700">{{ $p['end_date'] ?? ($p['due_date'] ?? 'N/A') }}</td>
                        <td class="px-4 py-3.5 text-surface-700">{{ $p['dept_desc'] ?? ($p['depart_id'] ?? 'N/A') }}</td>
                        <td class="px-4 py-3.5 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('projects.planning-overview', $p['planing_id'] ?? ($p['planning_id'] ?? 0)) }}" class="p-1.5 rounded-lg text-teal-600 hover:bg-teal-50 transition-colors" title="Edit">
                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/></svg>
                                </a>
                                <form method="POST" action="#" onsubmit="event.preventDefault(); if(confirm('Delete this planning record?')) Swal.fire({title:'Deleted',text:'Planning record deleted.',icon:'success',confirmButtonColor:'#02928E'});" class="inline">
                                    <button type="submit" class="p-1.5 rounded-lg text-danger-500 hover:bg-danger-50 transition-colors" title="Delete">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
</div>
@endif

@endsection
