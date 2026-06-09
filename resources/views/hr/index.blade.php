@extends('components.layouts.app')

@section('title', 'HR Management')

@section('content')

@php
    $stats = $stats ?? [];
    $deptEmployees = $deptEmployees ?? [];
    $departments = $departments ?? [];
    $selectedDepartment = $selectedDepartment ?? '';
    $employeeCode = $employeeCode ?? '';
    $cnic = $cnic ?? '';
@endphp

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">HR Management</h1>
        <p class="text-sm text-surface-500 mt-1">Manage employees, attendance, leaves, and recruitment</p>
    </div>
    <x-button variant="primary" size="sm" icon="user-plus">Add Employee</x-button>
</div>

{{-- Filters Row --}}
<div class="mb-6">
    <form method="GET" action="{{ route('hr.index') }}" class="flex flex-wrap items-end gap-4">
        <div class="w-full sm:w-56">
            <x-form-input label="Department" name="department" type="select" :value="$selectedDepartment">
                <option value="">All Departments</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept['dept_id'] ?? '' }}" {{ ($selectedDepartment === ($dept['dept_id'] ?? '')) ? 'selected' : '' }}>
                        {{ $dept['dept_desc'] ?? 'N/A' }}
                    </option>
                @endforeach
            </x-form-input>
        </div>
        <div class="w-full sm:w-44">
            <x-form-input label="Employee Code" name="employee_code" type="text" placeholder="EMP-0001" :value="$employeeCode" />
        </div>
        <div class="w-full sm:w-44">
            <x-form-input label="CNIC" name="cnic" type="text" placeholder="12345-1234567-1" :value="$cnic" />
        </div>
        <div class="flex items-center gap-2">
            <x-button variant="primary" size="sm" type="submit" icon="search">Search</x-button>
            @if($selectedDepartment !== '' || $employeeCode !== '' || $cnic !== '')
                <a href="{{ route('hr.index') }}" class="inline-flex items-center justify-center gap-2 font-semibold rounded-xl transition-all duration-200 text-sm px-3.5 py-2 text-surface-600 hover:bg-surface-100 hover:text-surface-800">
                    Clear
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Stats Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <x-stat-card title="Total Employees" value="{{ $stats['total'] ?? 0 }}" icon="users" color="primary" trend="8" trendLabel="New hires this month" />
    <x-stat-card title="Present Today" value="{{ $stats['present_today'] ?? 0 }}" icon="user-check" color="success" subtitle="Attendance Rate" />
    <x-stat-card title="On Leave" value="{{ $stats['on_leave'] ?? 0 }}" icon="calendar" color="warning" trend="2" trendLabel="Pending approvals" />
    <x-stat-card title="Open Positions" value="8" icon="user-plus" color="info" trend="3" trendLabel="Active recruitments" />
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-8">
    <x-card class="lg:col-span-2">
        <x-slot name="header">
            <span>Attendance Overview</span>
            <x-slot name="action">
                <x-badge variant="success" dot>Today: 92% Present</x-badge>
            </x-slot>
        </x-slot>
        <div x-data="attendanceChart" x-init="init()" class="h-[250px] sm:h-[300px]">
            <div id="attendance-chart" class="w-full h-full"></div>
        </div>
    </x-card>

    @php
    $allColors = ['#6366f1', '#10b981', '#f59e0b', '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316', '#84cc16', '#06b6d4'];
    $cssColors = ['bg-primary-500', 'bg-success-500', 'bg-warning-500', 'bg-info-500', 'bg-violet-500', 'bg-pink-500', 'bg-teal-500', 'bg-orange-500', 'bg-lime-500', 'bg-cyan-500'];
    $deptData = [];
    $deptSeries = [];
    $deptLabels = [];
    $deptColors = [];
    $idx = 0;
    foreach ($deptEmployees as $de) {
        $count = intval($de['emp_count'] ?? 0);
        $name = $de['dept_desc'] ?? 'Unknown';
        $deptData[] = ['name' => $name, 'count' => $count, 'color' => $allColors[$idx % count($allColors)], 'css' => $cssColors[$idx % count($cssColors)]];
        $deptSeries[] = $count;
        $deptLabels[] = $name;
        $deptColors[] = $allColors[$idx % count($allColors)];
        $idx++;
    }
    if (empty($deptData)) {
        $deptData = [['name' => 'No Data', 'count' => 0, 'color' => '#94a3b8', 'css' => 'bg-surface-400']];
        $deptSeries = [0];
        $deptLabels = ['No Data'];
        $deptColors = ['#94a3b8'];
    }
    @endphp
    <x-card>
        <x-slot name="header">Department Distribution</x-slot>
        <div x-data="deptChart" x-init="init()" class="h-[230px] sm:h-[260px]">
            <div id="dept-chart" class="w-full h-full"></div>
        </div>
        <div class="space-y-2 mt-2">
            @foreach($deptData as $dept)
            <div class="flex items-center justify-between text-sm">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full {{ $dept['css'] }}"></span>
                    <span class="text-surface-600">{{ $dept['name'] }}</span>
                </div>
                <span class="font-semibold">{{ $dept['count'] }}</span>
            </div>
            @endforeach
        </div>
    </x-card>
</div>

<x-card padding="p-0" class="overflow-hidden">
    <div class="flex items-center justify-between px-6 py-5 border-b border-surface-100">
        <h3 class="text-base font-semibold text-surface-800">Recent Employees</h3>
        <x-button variant="ghost" size="sm" icon="arrow-right" href="{{ route('hr.employees') }}">View All</x-button>
    </div>
    <x-empty-state title="No Employee Data" description="Employee records are available in the Employees section." icon="users" :actionUrl="route('hr.employees')" actionLabel="View Employees" />
</x-card>

@push('scripts')
<script>
(function() {
    function registerHrCharts(Alpine) {
        Alpine.data('attendanceChart', function() {
            return {
                chart: null,
                init: function() {
                    if (this.chart) { this.chart.destroy(); }
                    var el = this.$el.querySelector('#attendance-chart');
                    if (!el) return;
                    this.chart = new ApexCharts(el, {
                        series: [{ name: 'Present', data: [310,305,315,320,325,318,328], color: '#02928E' }, { name: 'Absent', data: [20,25,18,12,8,15,12], color: '#f87171' }],
                        chart: { type: 'bar', height: '100%', stacked: true, toolbar: { show: false }, fontFamily: 'Inter, system-ui, sans-serif', foreColor: '#94a3b8' },
                        plotOptions: { bar: { borderRadius: 8, borderRadiusApplication: 'end', columnWidth: '50%' } },
                        dataLabels: { enabled: false },
                        grid: { borderColor: '#f1f5f9', strokeDashArray: 4, xaxis: { lines: { show: false } } },
                        xaxis: { categories: ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] },
                        fill: { opacity: 1 },
                        legend: { position: 'top', horizontalAlign: 'right', markers: { radius: 12 } },
                    });
                    this.chart.render();
                },
                destroy: function() { if (this.chart) { this.chart.destroy(); this.chart = null; } }
            };
        });
        Alpine.data('deptChart', function() {
            return {
                chart: null,
                init: function() {
                    if (this.chart) { this.chart.destroy(); }
                    var el = this.$el.querySelector('#dept-chart');
                    if (!el) return;
                    this.chart = new ApexCharts(el, {
                        series: @json($deptSeries),
                        labels: @json($deptLabels),
                        colors: @json($deptColors),
                        chart: { type: 'donut', height: '100%', fontFamily: 'Inter, system-ui, sans-serif' },
                        plotOptions: { pie: { donut: { size: '65%', labels: { show: true, total: { show: true, label: 'Total', fontSize: '13px', fontWeight: 600, color: '#64748b', formatter: function() { return '{{ $stats["total"] ?? 356 }}'; } }, value: { fontSize: '22px', fontWeight: 700 } } } } },
                        stroke: { width: 0 }, legend: { show: false }, dataLabels: { enabled: false },
                    });
                    this.chart.render();
                },
                destroy: function() { if (this.chart) { this.chart.destroy(); this.chart = null; } }
            };
        });
    }

    if (typeof Alpine !== 'undefined') {
        registerHrCharts(Alpine);
    } else {
        (window.__alpineDataQueue = window.__alpineDataQueue || []).push(registerHrCharts);
    }
})();
</script>
@endpush

@endsection
