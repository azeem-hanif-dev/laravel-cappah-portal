@extends('components.layouts.app')

@section('content')
    @section('title', 'Dashboard')

    <!-- Welcome Banner -->
    <div class="relative mb-8 rounded-2xl bg-gradient-to-br from-surface-900 via-surface-800 to-primary-950 overflow-hidden shadow-xl">
        <!-- Background Pattern -->
        <div class="absolute inset-0 opacity-[0.03]">
            <svg class="w-full h-full" viewBox="0 0 800 200">
                <defs>
                    <pattern id="grid" width="40" height="40" patternUnits="userSpaceOnUse">
                        <path d="M 40 0 L 0 0 0 40" fill="none" stroke="white" stroke-width="0.5"/>
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#grid)"/>
            </svg>
        </div>
        <!-- Gradient Orbs -->
        <div class="absolute top-0 right-0 w-64 h-64 bg-primary-500/20 rounded-full blur-3xl -translate-y-1/2 translate-x-1/3"></div>
        <div class="absolute bottom-0 left-0 w-48 h-48 bg-info-500/10 rounded-full blur-3xl translate-y-1/3 -translate-x-1/3"></div>

        <div class="relative flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 p-6 sm:p-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-white tracking-tight">
                    Welcome back, <span class="text-gradient">{{ $currentUser['full_name'] ?? 'User' }}</span>
                </h1>
                <p class="mt-2 text-surface-400 text-sm max-w-lg">
                    Here&apos;s what&apos;s happening across your manufacturing operations today. Track projects, monitor machines, and manage your team efficiently.
                </p>
                <div class="flex items-center gap-3 mt-4">
                    <x-button variant="primary" size="sm" icon="plus">
                        New Project
                    </x-button>
                    <x-button variant="white" size="sm" icon="file-text">
                        Generate Report
                    </x-button>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-center">
                    <p class="text-2xl font-bold text-white">{{ date('d') }}</p>
                    <p class="text-xs text-surface-400 uppercase tracking-wider">{{ date('M Y') }}</p>
                </div>
                <div class="w-px h-12 bg-white/10"></div>
                <div class="text-center">
                    <p class="text-2xl font-bold text-success-400">98.5%</p>
                    <p class="text-xs text-surface-400 uppercase tracking-wider">Uptime</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <x-stat-card
            title="Active Projects"
            value="{{ $projectStats['total'] ?? 0 }}"
            icon="briefcase"
            color="primary"
            trend="{{ $projectStats['inprogress'] ?? 0 }}"
            trendLabel="in progress"
        />
        <x-stat-card
            title="Running Machines"
            value="{{ $machineStats['total'] ?? 0 }}"
            icon="cpu"
            color="success"
            trend="{{ $machineStats['running'] ?? 0 }}"
            trendLabel="in operation"
        />
        <x-stat-card
            title="Pending Orders"
            value="23"
            icon="shopping-cart"
            color="warning"
            trend="-5"
            trendLabel="Requires attention"
        />
        <x-stat-card
            title="Completed Projects"
            value="{{ $projectStats['completed'] ?? 0 }}"
            icon="shield"
            color="info"
            trend="{{ $projectStats['completed'] ?? 0 }}"
            trendLabel="successfully completed"
        />
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-8">
        <!-- Revenue Chart -->
        <x-card class="lg:col-span-2" padding="p-6">
            <x-slot name="header">
                <span>Production Overview</span>
                <x-slot name="action">
                    <div class="flex items-center gap-1" x-data="{ period: 'weekly' }">
                        <button @click="period = 'weekly'" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all duration-200" :class="period === 'weekly' ? 'bg-primary-600 text-white shadow-sm shadow-primary-500/20' : 'text-surface-500 hover:bg-surface-100'">Weekly</button>
                        <button @click="period = 'monthly'" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all duration-200" :class="period === 'monthly' ? 'bg-primary-600 text-white shadow-sm shadow-primary-500/20' : 'text-surface-500 hover:bg-surface-100'">Monthly</button>
                        <button @click="period = 'yearly'" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all duration-200" :class="period === 'yearly' ? 'bg-primary-600 text-white shadow-sm shadow-primary-500/20' : 'text-surface-500 hover:bg-surface-100'">Yearly</button>
                    </div>
                </x-slot>
            </x-slot>

            <div x-data="productionChart" x-init="init()" class="h-[280px] sm:h-[320px]">
                <div id="production-chart" class="w-full h-full"></div>
            </div>
        </x-card>

        <!-- Project Status -->
        <x-card padding="p-6">
            <x-slot name="header">
                <span>Project Status</span>
                <x-slot name="action">
                    <x-button variant="ghost" size="xs" icon="more-horizontal" />
                </x-slot>
            </x-slot>

            <div x-data="projectStatusChart" x-init="init()" class="h-[240px] sm:h-[260px]">
                <div id="project-status-chart" class="w-full h-full"></div>
            </div>

            <div class="space-y-2.5 mt-2">
                @php
                    $totalProj = $projectStats['total'] ?? 0;
                    $inprogress = $projectStats['inprogress'] ?? 0;
                    $completed = $projectStats['completed'] ?? 0;
                    $canceled = $projectStats['canceled'] ?? 0;
                    $created = $projectStats['created'] ?? 0;
                @endphp
                <div class="flex items-center justify-between text-sm">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-primary-500"></span>
                        <span class="text-surface-600">In Progress</span>
                    </div>
                    <span class="font-semibold text-surface-800">{{ $inprogress }}</span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-success-500"></span>
                        <span class="text-surface-600">Completed</span>
                    </div>
                    <span class="font-semibold text-surface-800">{{ $completed }}</span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-warning-500"></span>
                        <span class="text-surface-600">Created</span>
                    </div>
                    <span class="font-semibold text-surface-800">{{ $created }}</span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-danger-500"></span>
                        <span class="text-surface-600">Canceled</span>
                    </div>
                    <span class="font-semibold text-surface-800">{{ $canceled }}</span>
                </div>
            </div>
        </x-card>
    </div>

    <!-- Machine Efficiency + Recent Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-8">
        <!-- Machine Efficiency -->
        <x-card padding="p-6">
            <x-slot name="header">
                <span>Machine Efficiency</span>
                <x-slot name="action">
                    <x-badge variant="success" dot>All Online</x-badge>
                </x-slot>
            </x-slot>

            <div x-data="machineEfficiencyChart" x-init="init()" class="h-[250px] sm:h-[280px]">
                <div id="machine-efficiency-chart" class="w-full h-full"></div>
            </div>
        </x-card>

        <!-- Recent Activity -->
        <x-card padding="p-6">
            <x-slot name="header">
                <span>Recent Activity</span>
                <x-slot name="action">
                    <a href="{{ route('activity.index') }}" class="text-xs font-semibold text-primary-500 hover:text-primary-600 transition-colors">View All</a>
                </x-slot>
            </x-slot>

            <div class="space-y-0">
                @if(!empty($recentActivity))
                    @foreach($recentActivity as $activity)
                        <div class="flex items-start gap-3 py-3.5 border-b border-surface-100 last:border-0">
                            <div class="relative shrink-0 mt-1">
                                <div class="w-2 h-2 rounded-full bg-{{ $activity['color'] ?? 'primary' }}-500 ring-4 ring-{{ $activity['color'] ?? 'primary' }}-50"></div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-surface-700">{{ $activity['action'] }}</p>
                                <p class="text-xs text-surface-400 mt-0.5">{{ $activity['time'] }}</p>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="flex items-start gap-3 py-3.5 border-b border-surface-100 last:border-0">
                        <div class="relative shrink-0 mt-1">
                            <div class="w-2 h-2 rounded-full bg-primary-500 ring-4 ring-primary-50"></div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-surface-700">No recent activity</p>
                            <p class="text-xs text-surface-400 mt-0.5">Activity will appear here once recorded</p>
                        </div>
                    </div>
                @endif
            </div>
        </x-card>
    </div>

    <!-- Recent Projects Table -->
    <x-card padding="p-0" class="overflow-hidden">
        <div class="flex items-center justify-between px-6 py-5 border-b border-surface-100">
            <h3 class="text-base font-semibold text-surface-800">Recent Projects</h3>
            <x-button variant="ghost" size="sm" icon="arrow-right" href="{{ route('projects.index') }}">
                View All Projects
            </x-button>
        </div>

        <x-data-table
            :headers="[
                'name' => 'Project Name',
                'client' => 'Project Code',
                'status' => 'Status',
                'deadline' => 'Deadline',
            ]"
            :rows="
                collect($recentProjects ?? [])->map(function($p) {
                    return [
                        'name' => $p['sub_acc_id'] ?? ('Project #' . ($p['project_id'] ?? 'N/A')),
                        'client' => $p['sub_account_code_desc'] ?? $p['client_name'] ?? ($p['sub_acc_id'] ?? 'N/A'),
                        'status' => ucfirst(strtolower($p['status'] ?? 'Created')),
                        'deadline' => $p['due_date'] ?? $p['start_date'] ?? 'N/A',
                    ];
                })->toArray()
            "
        />
    </x-card>

    <!-- Charts Scripts -->
    @push('scripts')
    <script>
    (function() {
        // Define chart data from PHP before Alpine mounts
        @php
            $prodLabels = $productionData['labels'] ?? ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
            $prodCompleted = $productionData['completed'] ?? [0,0,0,0,0,0,0];
            $prodInprogress = $productionData['inprogress'] ?? [0,0,0,0,0,0,0];
            $prodPlanned = $productionData['planned'] ?? [0,0,0,0,0,0,0];
            $effMonths = $machineEfficiency['months'] ?? ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            $effData = $machineEfficiency['efficiency'] ?? [92,88,95,91,89,94,97,93,90,96,92,95];
        @endphp
        function registerAll(Alpine) {
            // Production Overview Chart
            Alpine.data('productionChart', function() {
                return {
                    chart: null,
                    init: function() {
                        if (this.chart) { this.chart.destroy(); }
                        var el = this.$el.querySelector('#production-chart');
                        if (!el) return;
                        var labels = @json($prodLabels);
                        var completed = @json($prodCompleted);
                        var inprogress = @json($prodInprogress);
                        var planned = @json($prodPlanned);
                        var options = {
                            series: [{
                                name: 'Completed', data: completed, color: '#6366f1'
                            }, {
                                name: 'In Progress', data: inprogress, color: '#a5b4fc'
                            }, {
                                name: 'Planned', data: planned, color: '#c7d2fe'
                            }],
                            chart: {
                                type: 'bar', height: '100%', stacked: true,
                                toolbar: { show: false },
                                fontFamily: 'Inter, system-ui, sans-serif',
                                foreColor: '#94a3b8',
                                animations: { enabled: true, easing: 'easeinout', speed: 800 }
                            },
                            plotOptions: { bar: { horizontal: false, borderRadius: 8, borderRadiusApplication: 'end', columnWidth: '55%' } },
                            dataLabels: { enabled: false },
                            stroke: { width: 0 },
                            grid: { borderColor: '#f1f5f9', strokeDashArray: 4, xaxis: { lines: { show: false } } },
                            xaxis: { categories: labels },
                            yaxis: { title: { text: 'Units' } },
                            fill: { opacity: 1 },
                            legend: { position: 'top', horizontalAlign: 'right', markers: { radius: 12 } },
                            tooltip: { y: { formatter: function(val) { return val + ' units'; } } }
                        };
                        this.chart = new ApexCharts(el, options);
                        this.chart.render();
                    },
                    destroy: function() { if (this.chart) { this.chart.destroy(); this.chart = null; } }
                };
            });

            // Project Status Chart
            Alpine.data('projectStatusChart', function() {
                return {
                    chart: null,
                    init: function() {
                        if (this.chart) { this.chart.destroy(); }
                        var el = this.$el.querySelector('#project-status-chart');
                        if (!el) return;
                        var options = {
                            series: [{{ $inprogress }}, {{ $completed }}, {{ $created }}, {{ $canceled }}],
                            labels: ['In Progress', 'Completed', 'Created', 'Canceled'],
                            colors: ['#6366f1', '#10b981', '#f59e0b', '#ef4444'],
                            chart: { type: 'donut', height: '100%', fontFamily: 'Inter, system-ui, sans-serif' },
                            plotOptions: { pie: { donut: { size: '70%', labels: { show: true, total: { show: true, label: 'Total Projects', fontSize: '13px', fontWeight: 600, color: '#64748b', formatter: function() { return '{{ $totalProj }}'; } }, value: { fontSize: '24px', fontWeight: 700, color: '#0f172a' } } } } },
                            stroke: { width: 0 },
                            legend: { show: false },
                            dataLabels: { enabled: false }
                        };
                        this.chart = new ApexCharts(el, options);
                        this.chart.render();
                    },
                    destroy: function() { if (this.chart) { this.chart.destroy(); this.chart = null; } }
                };
            });

            // Machine Efficiency Chart
            Alpine.data('machineEfficiencyChart', function() {
                return {
                    chart: null,
                    init: function() {
                        if (this.chart) { this.chart.destroy(); }
                        var el = this.$el.querySelector('#machine-efficiency-chart');
                        if (!el) return;
                        var effMonths = @json($effMonths);
                        var effData = @json($effData);
                        var options = {
                            series: [{ name: 'Efficiency %', data: effData }],
                            chart: { type: 'area', height: '100%', toolbar: { show: false }, fontFamily: 'Inter, system-ui, sans-serif', foreColor: '#94a3b8' },
                            dataLabels: { enabled: false },
                            stroke: { curve: 'smooth', width: 3, colors: ['#6366f1'] },
                            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05, stops: [0, 100], colorStops: [{ offset: 0, color: '#6366f1', opacity: 0.35 }, { offset: 100, color: '#6366f1', opacity: 0.02 }] } },
                            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                            xaxis: { categories: effMonths },
                            yaxis: { min: 80, max: 100, tickAmount: 4, labels: { formatter: function(val) { return val + '%'; } } },
                            tooltip: { y: { formatter: function(val) { return val + '%'; } } }
                        };
                        this.chart = new ApexCharts(el, options);
                        this.chart.render();
                    },
                    destroy: function() { if (this.chart) { this.chart.destroy(); this.chart = null; } }
                };
            });
        }

        // Auto-resize handler for all ApexCharts
        var resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                if (typeof ApexCharts === 'undefined') return;
                document.querySelectorAll('.apexcharts-canvas').forEach(function(canvas) {
                    var chart = ApexCharts.getChartByID(canvas.parentElement ? canvas.parentElement.id : null);
                    if (chart) chart.updateOptions({}, false, false);
                });
            }, 250);
        });

        // Queue for when Alpine is available (module scripts are deferred)
        if (typeof Alpine !== 'undefined') {
            registerAll(Alpine);
        } else {
            (window.__alpineDataQueue = window.__alpineDataQueue || []).push(registerAll);
        }
    })();
    </script>
    @endpush

@endsection
