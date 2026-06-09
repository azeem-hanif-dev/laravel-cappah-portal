@extends('components.layouts.app')

@section('title', 'Projects')

@section('content')

@php
    $stats = $stats ?? ['total' => 0, 'inprogress' => 0, 'completed' => 0, 'canceled' => 0];
    $departments = $departments ?? [];
    $selectedDepartment = $selectedDepartment ?? '';
    $selectedStatus = $selectedStatus ?? '';
    $statuses = ['CREATED', 'INPROCESS', 'COMPLETED', 'CANCELED', 'HOLD'];
@endphp

{{-- Page Header --}}
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-neutral-900">Projects</h1>
        <p class="text-sm text-neutral-500 mt-1">Manage and track all manufacturing projects</p>
    </div>
    <a href="{{ route('projects.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm shadow-sm transition-colors">
        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        New Project
    </a>
</div>

{{-- Filter Bar --}}
<form method="GET" action="{{ route('projects.index') }}" class="flex flex-wrap items-end gap-3 mb-6 bg-white p-4 rounded-2xl border border-neutral-200 shadow-sm">
    <div class="w-full sm:w-52">
        <label class="block text-xs font-semibold text-neutral-500 mb-1 uppercase tracking-wider">Department</label>
        <select name="department" class="w-full px-3 py-2 border border-neutral-200 rounded-xl text-sm bg-white text-neutral-700 focus:ring-2 focus:ring-neutral-400/20 focus:border-neutral-300">
            <option value="">All Departments</option>
            @foreach($departments as $dept)
                <option value="{{ $dept['dept_id'] ?? '' }}" {{ ($selectedDepartment === ($dept['dept_id'] ?? '')) ? 'selected' : '' }}>{{ $dept['dept_desc'] ?? 'N/A' }}</option>
            @endforeach
        </select>
    </div>
    <div class="w-full sm:w-44">
        <label class="block text-xs font-semibold text-neutral-500 mb-1 uppercase tracking-wider">Status</label>
        <select name="status" class="w-full px-3 py-2 border border-neutral-200 rounded-xl text-sm bg-white text-neutral-700 focus:ring-2 focus:ring-neutral-400/20 focus:border-neutral-300">
            <option value="">All Statuses</option>
            @foreach($statuses as $st)
                <option value="{{ $st }}" {{ ($selectedStatus === $st) ? 'selected' : '' }}>{{ ucfirst(strtolower($st)) }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition-colors">
        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path d="M3 4a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v2.586a1 1 0 0 1-.293.707l-6.414 6.414a1 1 0 0 0-.293.707V17l-4 4v-6.586a1 1 0 0 0-.293-.707L3.293 7.293A1 1 0 0 1 3 6.586V4z"/></svg>
        Filter
    </button>
    @if($selectedDepartment !== '' || $selectedStatus !== '')
        <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 text-neutral-600 hover:text-neutral-800 font-semibold rounded-xl text-sm hover:bg-neutral-100 transition-colors">Clear</a>
    @endif
</form>

{{-- Stats Row --}}
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-4 border border-neutral-200 shadow-sm">
        <p class="text-xs text-neutral-400 font-medium uppercase tracking-wider">Total Projects</p>
        <p class="text-2xl font-bold text-neutral-900 mt-1">{{ $stats['total'] ?? 0 }}</p>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-neutral-200 shadow-sm">
        <p class="text-xs text-neutral-400 font-medium uppercase tracking-wider">In Progress</p>
        <p class="text-2xl font-bold text-neutral-900 mt-1">{{ $stats['inprogress'] ?? 0 }}</p>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-neutral-200 shadow-sm">
        <p class="text-xs text-neutral-400 font-medium uppercase tracking-wider">Completed</p>
        <p class="text-2xl font-bold text-neutral-900 mt-1">{{ $stats['completed'] ?? 0 }}</p>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-neutral-200 shadow-sm">
        <p class="text-xs text-neutral-400 font-medium uppercase tracking-wider">Canceled</p>
        <p class="text-2xl font-bold text-neutral-900 mt-1">{{ $stats['canceled'] ?? 0 }}</p>
    </div>
</div>

{{-- Projects Table --}}
<div class="bg-white rounded-2xl border border-neutral-200 shadow-sm overflow-hidden">
    @if(empty($projects))
        <div class="text-center py-16 px-4">
            <div class="w-16 h-16 bg-neutral-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-neutral-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <p class="text-neutral-700 font-medium">No projects found</p>
            <p class="text-neutral-400 text-sm mt-1">Get started by creating your first project.</p>
            <a href="{{ route('projects.create') }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white font-semibold rounded-xl text-sm transition-colors">
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Add Project
            </a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-neutral-50 border-b border-neutral-200">
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-neutral-500 uppercase tracking-wider">Project Name</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-neutral-500 uppercase tracking-wider">Project Code</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-neutral-500 uppercase tracking-wider">Department</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-neutral-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-neutral-500 uppercase tracking-wider">Due Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @foreach($projects as $p)
                    @php
                        $projStatus = $p['status'] ?? 'CREATED';
                        $statusClasses = match($projStatus) {
                            'COMPLETED' => 'bg-neutral-900 text-white',
                            'INPROCESS' => 'bg-neutral-100 text-neutral-700 ring-1 ring-inset ring-neutral-200',
                            'CANCELED' => 'bg-neutral-600 text-white',
                            'HOLD' => 'bg-neutral-800 text-white',
                            default => 'bg-neutral-100 text-neutral-600 ring-1 ring-inset ring-neutral-300',
                        };
                    @endphp
                    <tr class="border-b border-neutral-100 hover:bg-neutral-25/80 transition-colors">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('projects.show', $p['project_id']) }}" class="text-primary-600 font-medium hover:underline">
                                {{ $p['sub_acc_id'] ?? ('Project #' . ($p['project_id'] ?? 'N/A')) }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5 text-neutral-700">{{ $p['client_name'] ?? ($p['sub_account_code_desc'] ?? 'N/A') }}</td>
                        <td class="px-5 py-3.5 text-neutral-700">{{ $p['depart_id'] ?? 'N/A' }}</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $statusClasses }}">{{ $projStatus }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-neutral-500">{{ substr($p['due_date'] ?? $p['start_date'] ?? '', 0, 10) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
