@extends('components.layouts.app')

@section('title', 'Project Overview')

@section('content')
@php
    $project = $project ?? [];
    $title = $project['sub_account_code_desc'] ?? ($project['client_name'] ?? 'Unknown Project');
    $status = $project['status'] ?? 'CREATED';
    $startDate = !empty($project['start_date']) ? date('d-M-y', strtotime($project['start_date'])) : 'N/A';
    $dueDate = !empty($project['due_date']) ? date('d-M-y', strtotime($project['due_date'])) : 'N/A';
    $targetHours = $project['target_hours'] ?? 0;
    $remarks = $project['remarks'] ?? '';
    $department = $project['dept_desc'] ?? ($project['depart_id'] ?? 'N/A');
    $departId = $project['depart_id'] ?? '';
    $subAccId = $project['sub_acc_id'] ?? '';

    $deptHours = $deptHours ?? 0;
    $deptEmployees = $deptEmployees ?? 0;
    $todayPresent = $todayPresent ?? 0;
    $todayAvailableHours = $todayAvailableHours ?? 0;
    $todayConsumedHours = $todayConsumedHours ?? 0;
    $laborCost = $laborCost ?? 0;
    $spentHours = $spentHours ?? 0;
    $totalProjectHours = $totalProjectHours ?? 0;

    $totalMaterialCost = $totalMaterialCost ?? 0;
    $totalSpentLaborCost = $totalSpentLaborCost ?? 0;
    $finRate = $finRate ?? 0;
    $totalProjectCost = $totalProjectCost ?? 0;

    $subProjectCount = $subProjectCount ?? 0;
    $subTargetHours = $subTargetHours ?? 0;
    $subSpentHours = $subSpentHours ?? 0;
    $subProjectCost = $subProjectCost ?? 0;

    $projectAge = $projectAge ?? ['type' => '', 'label' => '', 'days' => 0];
    $projectType = $project['type'] ?? 'MAIN';
    $mainProjectName = $mainProjectName ?? '';
    $displayTitle = $projectType === 'SUB' ? "$title - SUB PROJECT of ($mainProjectName)" : "MAIN PROJECT: $title";

    $statusColor = match($status) {
        'INPROCESS' => '#525252',
        'CREATED' => '#8a8a8a',
        'COMPLETED' => '#1a1a1a',
        'CANCELED' => '#6b6b6b',
        default => '#8a8a8a'
    };

    $id = $project['project_id'] ?? 0;
    $subItemCount = $subItemCount ?? 0;
    $commentCount = $commentCount ?? 0;
    $calcCount = $calcCount ?? 0;
    $materialCount = $materialCount ?? 0;
    $purchaseCount = $purchaseCount ?? 0;
@endphp

<style>
.disabledbutton { pointer-events: none; opacity: 0.5; filter: grayscale(1); }
</style>

{{-- Breadcrumb --}}
<div class="flex items-center gap-2 text-sm mb-6 flex-wrap">
    <a href="{{ route('dashboard') }}" class="text-neutral-400 hover:text-neutral-700 transition-colors">Dashboard</a>
    <span class="text-neutral-300">/</span>
    <a href="{{ route('projects.index', ['department' => $departId]) }}" class="text-neutral-400 hover:text-neutral-700 transition-colors">Project Dashboard</a>
    @if($projectType === 'SUB')
        <span class="text-neutral-300">/</span>
        <a href="{{ route('projects.show', $project['main_project_id'] ?? 0) }}" class="text-neutral-400 hover:text-neutral-700 transition-colors">MAIN Project</a>
    @endif
    <span class="text-neutral-300">/</span>
    <span class="text-neutral-700 font-medium">Project Overview</span>
</div>

{{-- Title --}}
<div class="text-center mb-6">
    <h2 class="text-xl font-bold text-neutral-900">Project Overview</h2>
    <h4 class="text-base font-bold text-neutral-700 mt-2">{{ $displayTitle }}</h4>
</div>

{{-- Project Menu Tabs --}}
<div class="flex flex-wrap gap-1 mb-6 border-b border-neutral-200 overflow-x-auto">
    @php
    $tabs = [
        ['label' => 'Overview',   'route' => 'projects.show',            'active' => true],
        ['label' => 'Update',     'route' => 'projects.edit',            'active' => false],
        ['label' => 'Comments',   'route' => 'projects.comments',        'count' => $commentCount],
        ['label' => 'Sub Items',  'route' => 'projects.sub-items',       'count' => $subItemCount],
        ['label' => 'Sub Projects', 'route' => 'projects.index',         'active' => false],
        ['label' => 'Calculations','route' => 'projects.calculations',   'count' => $calcCount],
        ['label' => 'Materials',  'route' => 'projects.material',        'count' => $materialCount],
        ['label' => 'Purchase',   'route' => 'projects.purchase',        'count' => $purchaseCount],
        ['label' => 'Complaints', 'route' => 'projects.complaints.project','active' => false],
        ['label' => 'Work Orders','route' => 'projects.workorders.project','active' => false],
        ['label' => 'Status',     'route' => 'projects.status-manage',   'active' => false],
        ['label' => 'Files',      'route' => 'projects.files',           'active' => false],
    ];
    @endphp
    @foreach($tabs as $tab)
        @php $isActive = $tab['active'] ?? request()->routeIs($tab['route']); @endphp
        <a href="{{ isset($id) ? route($tab['route'], $id) : route($tab['route']) }}"
           class="px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors
                  {{ $isActive ? 'text-neutral-900 border-b-2 border-neutral-900 -mb-px' : 'text-neutral-500 hover:text-neutral-700 hover:bg-neutral-50 rounded-t-lg' }}">
            {{ $tab['label'] }}
            @if(isset($tab['count']) && $tab['count'] > 0)
                <span class="ml-1 text-xs bg-neutral-200 text-neutral-600 px-1.5 py-0.5 rounded-full">{{ $tab['count'] }}</span>
            @endif
        </a>
    @endforeach
</div>

{{-- Department & Project Name --}}
<div class="text-center mb-5">
    <h4 class="font-bold text-neutral-900 text-lg">{{ $title }}</h4>
    <h4 class="font-bold text-neutral-500 text-sm">Department: {{ $department }}</h4>
</div>

{{-- Total Project Cost --}}
@if($totalProjectCost > 0)
<div class="text-center mb-6">
    <h4 class="text-neutral-500 text-sm">Total Project Cost:
        <b class="text-neutral-900"><u>{{ number_format($totalProjectCost, 2) }}</u></b>
    </h4>
</div>
@endif

{{-- Main Content Grid --}}
<div class="my-3 {{ $status === 'COMPLETED' ? 'disabledbutton' : '' }}" id="content-area">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left Column: Image + Info --}}
        <div class="lg:col-span-5">
            <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm overflow-hidden">
                <div class="text-center p-4">
                    <div class="bg-neutral-50 rounded-xl p-3 flex items-center justify-center" style="min-height: 200px;">
                        @if(!empty($project['img'] ?? ''))
                        <img id="myImg" alt="Project Image" class="max-h-48 object-contain" src="data:image/bmp;base64,{{ $project['img'] }}" />
                        @else
                        <div class="text-center text-neutral-400">
                            <svg class="w-16 h-16 mx-auto mb-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            <p class="text-sm">No image attached</p>
                        </div>
                        @endif
                    </div>
                </div>
                <div class="px-5 pb-4">
                    <h6 class="text-xs font-bold text-neutral-500 uppercase tracking-wider mb-1">Project Name</h6>
                    <p class="text-sm text-neutral-800">{{ $title }}</p>
                </div>
                <div class="px-5 pb-5">
                    <h6 class="text-xs font-bold text-neutral-500 uppercase tracking-wider mb-1">Description</h6>
                    <p class="text-sm text-neutral-800">{{ $remarks ?: 'No description' }}</p>
                </div>
            </div>
        </div>

        {{-- Right Column: Stats Grid (2 columns of panels) --}}
        <div class="lg:col-span-7">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                {{-- 1. Department Details --}}
                <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-neutral-100">
                        <h5 class="text-xs font-bold text-neutral-900 uppercase tracking-wider">DEPARTMENTS <span class="text-neutral-400 font-medium">DETAILS</span></h5>
                    </div>
                    <div class="p-5 space-y-2.5">
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Department Hours</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $deptHours }} Hours</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Total Employees</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $deptEmployees }} EMP</span>
                        </div>
                    </div>
                </div>

                {{-- 2. Project Progress / Status --}}
                <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-neutral-100">
                        <h5 class="text-xs font-bold text-neutral-900 uppercase tracking-wider">PROJECT <span class="text-neutral-400 font-medium">Progress</span></h5>
                    </div>
                    <div class="p-5">
                        <div class="flex items-center gap-3">
                            <svg class="w-10 h-10 shrink-0" style="color:{{ $statusColor }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10" stroke-dasharray="63" stroke-dashoffset="{{ $status === 'COMPLETED' ? '0' : '30' }}" />
                            </svg>
                            <p class="text-lg font-bold text-neutral-900">{{ $status }}</p>
                        </div>
                    </div>
                </div>

                {{-- 3. Today Details --}}
                <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-neutral-100">
                        <h5 class="text-xs font-bold text-neutral-900 uppercase tracking-wider">TODAY <span class="text-neutral-400 font-medium">DETAILS</span></h5>
                    </div>
                    <div class="p-5 space-y-2.5">
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Present Employees</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $todayPresent }} Emp</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Today Available Hrs</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $todayAvailableHours }} Hrs</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Today Consumed Hrs</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $todayConsumedHours }} Hrs</span>
                        </div>
                    </div>
                </div>

                {{-- 4. Project Details --}}
                <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-neutral-100">
                        <h5 class="text-xs font-bold text-neutral-900 uppercase tracking-wider">PROJECT <span class="text-neutral-400 font-medium">DETAILS</span></h5>
                    </div>
                    <div class="p-5 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Project Start Date</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $startDate }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Project End Date</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $dueDate }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Project Target Hours</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $targetHours }} Hrs</span>
                        </div>
                        <div class="flex justify-between border-b border-neutral-100 pb-2">
                            <span class="text-sm font-semibold text-neutral-700">Total Spent Hours</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $spentHours }} Hrs</span>
                        </div>
                        <h5 class="text-xs font-bold text-neutral-500 uppercase tracking-wider pt-1">PROJECT AGE</h5>
                        @if($projectAge['type'] === 'late')
                            <div class="flex justify-between">
                                <span class="text-sm font-semibold text-neutral-700">Late Days</span>
                                <span class="text-sm font-bold text-neutral-900">{{ $projectAge['days'] }}</span>
                            </div>
                        @elseif($projectAge['type'] === 'remaining')
                            <div class="flex justify-between">
                                <span class="text-sm font-semibold text-neutral-700">Remaining Days</span>
                                <span class="text-sm font-bold text-neutral-900">{{ $projectAge['days'] }}</span>
                            </div>
                        @elseif($projectAge['type'] === 'completed_late')
                            <div class="flex justify-between">
                                <span class="text-sm font-semibold text-neutral-700">Late Days</span>
                                <span class="text-sm font-bold text-neutral-900">{{ $projectAge['days'] }}</span>
                            </div>
                        @elseif($projectAge['type'] === 'completed_before')
                            <span class="text-xs font-bold text-neutral-500 uppercase tracking-wider">PROJECT COMPLETED</span>
                            <div class="flex justify-between">
                                <span class="text-sm font-semibold text-neutral-700">Before Days</span>
                                <span class="text-sm font-bold text-neutral-900">{{ $projectAge['days'] }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- 5. Total Project Details --}}
                <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-neutral-100">
                        <h5 class="text-xs font-bold text-neutral-900 uppercase tracking-wider">TOTAL PROJECT <span class="text-neutral-400 font-medium">DETAILS</span></h5>
                    </div>
                    <div class="p-5">
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">TOTAL PROJECT HOURS</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $totalProjectHours }}</span>
                        </div>
                    </div>
                </div>

                {{-- 6. Sub Projects Details --}}
                <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-neutral-100">
                        <h5 class="text-xs font-bold text-neutral-900 uppercase tracking-wider">SUB PROJECTS <span class="text-neutral-400 font-medium">DETAILS</span></h5>
                    </div>
                    <div class="p-5 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">TOTAL SUB PROJECTS</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $subProjectCount }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Sub Projects Target Hours</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $subTargetHours }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Sub Projects Spent Hours</span>
                            <span class="text-sm font-bold text-neutral-900">{{ $subSpentHours }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">Sub Projects Cost</span>
                            <span class="text-sm font-bold text-neutral-900">{{ number_format($subProjectCost, 2) }}</span>
                        </div>
                    </div>
                </div>

                {{-- 7. Projects Cost Details --}}
                <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-neutral-100">
                        <h5 class="text-xs font-bold text-neutral-900 uppercase tracking-wider">PROJECTS COST <span class="text-neutral-400 font-medium">DETAILS</span></h5>
                    </div>
                    <div class="p-5 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">TOTAL MATERIAL COST</span>
                            <span class="text-sm font-bold text-neutral-900">{{ number_format($totalMaterialCost, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">TOTAL SPENT LABOUR COST</span>
                            <span class="text-sm font-bold text-neutral-900">{{ number_format($totalSpentLaborCost, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm font-semibold text-neutral-700">TOTAL LABOUR COST</span>
                            <span class="text-sm font-bold text-neutral-900">{{ number_format($laborCost, 2) }}</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

@if($status === 'CANCELLED' || $projectType === 'SUB')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var status = "{{ $status }}";
    var type = "{{ $projectType }}";
    if (status === 'CANCELLED') {
        document.getElementById('content-area').classList.add('disabledbutton');
    }
    if (type === 'SUB') {
        document.querySelectorAll('.sub').forEach(function(el) { el.classList.add('disabledbutton'); });
    }
});
</script>
@endif

@endsection
