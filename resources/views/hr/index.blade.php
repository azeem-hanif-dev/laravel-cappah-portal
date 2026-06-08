@extends('components.layouts.app')

@section('content')
    @section('title', 'HR Management')

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-surface-900">HR Management</h1>
            <p class="text-sm text-surface-500 mt-1">Manage employees, attendance, leaves, and recruitment</p>
        </div>
        <x-button variant="primary" size="sm" icon="user-plus">Add Employee</x-button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <x-stat-card title="Total Employees" value="356" icon="users" color="primary" trend="8" trendLabel="New hires this month" />
        <x-stat-card title="Present Today" value="328" icon="user-check" color="success" trend="92" subtitle="Attendance Rate" />
        <x-stat-card title="On Leave" value="16" icon="calendar" color="warning" trend="2" trendLabel="Pending approvals" />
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
        $deptData = [
            ['name' => 'Engineering', 'count' => 82, 'color' => '#6366f1', 'css' => 'bg-primary-500'],
            ['name' => 'Manufacturing', 'count' => 145, 'color' => '#10b981', 'css' => 'bg-success-500'],
            ['name' => 'Quality', 'count' => 48, 'color' => '#f59e0b', 'css' => 'bg-warning-500'],
            ['name' => 'Admin', 'count' => 38, 'color' => '#3b82f6', 'css' => 'bg-info-500'],
            ['name' => 'R&D', 'count' => 43, 'color' => '#8b5cf6', 'css' => 'bg-violet-500'],
        ];
        $deptSeries = array_column($deptData, 'count');
        $deptLabels = array_column($deptData, 'name');
        $deptColors = array_column($deptData, 'color');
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
        <x-data-table
            :headers="['name' => 'Name', 'department' => 'Department', 'role' => 'Role', 'status' => 'Status', 'join_date' => 'Join Date', 'email' => 'Email']"
            :rows="[
                ['name' => 'Sarah Johnson', 'department' => 'Engineering', 'role' => 'Sr. Engineer', 'status' => 'Active', 'join_date' => 'Mar 15, 2024', 'email' => 'sarah.j@cappah.com'],
                ['name' => 'Mike Chen', 'department' => 'Manufacturing', 'role' => 'Production Lead', 'status' => 'Active', 'join_date' => 'Jul 02, 2023', 'email' => 'mike.c@cappah.com'],
                ['name' => 'Anna Lee', 'department' => 'Design', 'role' => 'UX Designer', 'status' => 'Active', 'join_date' => 'Jan 10, 2025', 'email' => 'anna.l@cappah.com'],
                ['name' => 'David Kim', 'department' => 'R&D', 'role' => 'Research Lead', 'status' => 'On Leave', 'join_date' => 'Sep 20, 2022', 'email' => 'david.k@cappah.com'],
                ['name' => 'Lisa Brown', 'department' => 'Quality', 'role' => 'QC Manager', 'status' => 'Active', 'join_date' => 'Apr 05, 2023', 'email' => 'lisa.b@cappah.com'],
            ]"
        />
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
                            series: [{ name: 'Present', data: [310,305,315,320,325,318,328], color: '#6366f1' }, { name: 'Absent', data: [20,25,18,12,8,15,12], color: '#f87171' }],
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
                            plotOptions: { pie: { donut: { size: '65%', labels: { show: true, total: { show: true, label: 'Total', fontSize: '13px', fontWeight: 600, color: '#64748b', formatter: function() { return '356'; } }, value: { fontSize: '22px', fontWeight: 700 } } } } },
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
