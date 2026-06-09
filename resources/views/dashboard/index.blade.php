@extends('components.layouts.app')

@section('title', 'Dashboard')

@section('content')

@php
    $user = $user ?? [];
    $projectStats = $projectStats ?? ['total' => 0, 'created' => 0, 'inprogress' => 0, 'completed' => 0, 'canceled' => 0];
    $machineStats = $machineStats ?? ['total' => 0, 'running' => 0, 'maintenance' => 0, 'offline' => 0];
    $recentProjects = $recentProjects ?? [];
    $productionData = $productionData ?? ['labels' => ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'], 'completed' => [0,0,0,0,0,0,0], 'inprogress' => [0,0,0,0,0,0,0], 'planned' => [0,0,0,0,0,0,0]];
    $machineEfficiency = $machineEfficiency ?? ['months' => ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'], 'efficiency' => [92,88,95,91,89,94,97,93,90,96,92,95]];
    $recentActivity = $recentActivity ?? [];

    $userName = $user['full_name'] ?? $user['first_name'] ?? 'User';
    $totalProj = $projectStats['total'] ?? 0;
    $inprogress = $projectStats['inprogress'] ?? 0;
    $completed = $projectStats['completed'] ?? 0;
    $canceled = $projectStats['canceled'] ?? 0;
    $created = $projectStats['created'] ?? 0;
@endphp

{{-- Welcome Header --}}
<div class="mb-8">
    <h1 class="text-2xl font-bold text-neutral-900">Welcome back, {{ $userName }}</h1>
    <p class="mt-1 text-sm text-neutral-500">Here's what's happening across your manufacturing operations today.</p>
</div>

{{-- Stat Cards --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm font-medium text-neutral-500">Total Projects</p>
            <div class="w-10 h-10 rounded-xl bg-neutral-100 flex items-center justify-center">
                <svg class="w-5 h-5 text-neutral-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            </div>
        </div>
        <p class="text-2xl font-bold text-neutral-900">{{ $totalProj }}</p>
        <p class="text-xs text-neutral-400 mt-1">{{ $inprogress }} in progress</p>
    </div>

    <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm font-medium text-neutral-500">Running Machines</p>
            <div class="w-10 h-10 rounded-xl bg-neutral-100 flex items-center justify-center">
                <svg class="w-5 h-5 text-neutral-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><rect x="4" y="4" width="16" height="16" rx="2" ry="2"/><rect x="9" y="9" width="6" height="6"/><line x1="9" y1="1" x2="9" y2="4"/><line x1="15" y1="1" x2="15" y2="4"/><line x1="9" y1="20" x2="9" y2="23"/><line x1="15" y1="20" x2="15" y2="23"/><line x1="20" y1="9" x2="23" y2="9"/><line x1="20" y1="14" x2="23" y2="14"/><line x1="1" y1="9" x2="4" y2="9"/><line x1="1" y1="14" x2="4" y2="14"/></svg>
            </div>
        </div>
        <p class="text-2xl font-bold text-neutral-900">{{ $machineStats['running'] ?? 0 }}/{{ $machineStats['total'] ?? 0 }}</p>
        <p class="text-xs text-neutral-400 mt-1">machines online</p>
    </div>

    <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm font-medium text-neutral-500">Pending</p>
            <div class="w-10 h-10 rounded-xl bg-neutral-100 flex items-center justify-center">
                <svg class="w-5 h-5 text-neutral-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            </div>
        </div>
        <p class="text-2xl font-bold text-neutral-900">{{ $created }}</p>
        <p class="text-xs text-neutral-400 mt-1">requires attention</p>
    </div>

    <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-3">
            <p class="text-sm font-medium text-neutral-500">Completed</p>
            <div class="w-10 h-10 rounded-xl bg-neutral-100 flex items-center justify-center">
                <svg class="w-5 h-5 text-neutral-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
        </div>
        <p class="text-2xl font-bold text-neutral-900">{{ $completed }}</p>
        <p class="text-xs text-neutral-400 mt-1">successfully completed</p>
    </div>
</div>

{{-- Charts Row --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-8">
    {{-- Production Overview --}}
    <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-semibold text-neutral-800">Production Overview</h3>
            <div class="flex items-center gap-1" x-data="{ period: 'weekly' }">
                <button @click="period = 'weekly'" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all duration-200" :class="period === 'weekly' ? 'bg-primary-600 text-white' : 'text-neutral-500 hover:bg-neutral-100'">Weekly</button>
                <button @click="period = 'monthly'" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all duration-200" :class="period === 'monthly' ? 'bg-primary-600 text-white' : 'text-neutral-500 hover:bg-neutral-100'">Monthly</button>
                <button @click="period = 'yearly'" class="px-3 py-1.5 text-xs font-semibold rounded-lg transition-all duration-200" :class="period === 'yearly' ? 'bg-primary-600 text-white' : 'text-neutral-500 hover:bg-neutral-100'">Yearly</button>
            </div>
        </div>

        <div x-data="productionChart" x-init="init()" class="h-[280px] sm:h-[320px]">
            <div id="production-chart" class="w-full h-full"></div>
        </div>
    </div>

    {{-- Machine Efficiency --}}
    <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-semibold text-neutral-800">Machine Efficiency</h3>
            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-semibold bg-neutral-100 text-neutral-700">
                <span class="w-1.5 h-1.5 rounded-full bg-neutral-600"></span>
                {{ $machineStats['running'] ?? 0 }} Running
            </span>
        </div>

        <div x-data="machineEfficiencyChart" x-init="init()" class="h-[250px] sm:h-[280px]">
            <div id="machine-efficiency-chart" class="w-full h-full"></div>
        </div>
    </div>
</div>

{{-- Recent Activity + Projects --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-8">
    {{-- Recent Activity --}}
    <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-base font-semibold text-neutral-800">Recent Activity</h3>
            <a href="{{ route('activity.index') }}" class="text-xs font-semibold text-neutral-600 hover:text-neutral-800 transition-colors">View All</a>
        </div>

        <div class="space-y-0">
            @if(!empty($recentActivity))
                @foreach($recentActivity as $activity)
                    <div class="flex items-start gap-3 py-3.5 border-b border-neutral-100 last:border-0">
                        <div class="relative shrink-0 mt-1">
                            <div class="w-2 h-2 rounded-full bg-neutral-600 ring-4 ring-neutral-100"></div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-neutral-700">{{ $activity['action'] }}</p>
                            <p class="text-xs text-neutral-400 mt-0.5">{{ $activity['time'] }}</p>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="flex items-start gap-3 py-3.5">
                    <div class="relative shrink-0 mt-1">
                        <div class="w-2 h-2 rounded-full bg-neutral-400 ring-4 ring-neutral-100"></div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-neutral-700">No recent activity</p>
                        <p class="text-xs text-neutral-400 mt-0.5">Activity will appear here once recorded</p>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Project Status Donut --}}
    <div class="bg-white rounded-2xl border border-neutral-200 shadow-sm p-6">
        <h3 class="text-base font-semibold text-neutral-800 mb-5">Project Status</h3>

        <div x-data="projectStatusChart" x-init="init()" class="h-[240px] sm:h-[260px]">
            <div id="project-status-chart" class="w-full h-full"></div>
        </div>

        <div class="space-y-2.5 mt-2">
            <div class="flex items-center justify-between text-sm">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-neutral-600"></span>
                    <span class="text-neutral-600">In Progress</span>
                </div>
                <span class="font-semibold text-neutral-800">{{ $inprogress }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-neutral-900"></span>
                    <span class="text-neutral-600">Completed</span>
                </div>
                <span class="font-semibold text-neutral-800">{{ $completed }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-neutral-400"></span>
                    <span class="text-neutral-600">Created</span>
                </div>
                <span class="font-semibold text-neutral-800">{{ $created }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-neutral-200"></span>
                    <span class="text-neutral-600">Canceled</span>
                </div>
                <span class="font-semibold text-neutral-800">{{ $canceled }}</span>
            </div>
        </div>
    </div>
</div>

{{-- Recent Projects Table --}}
<div class="bg-white rounded-2xl border border-neutral-200 shadow-sm overflow-hidden">
    <div class="flex items-center justify-between px-6 py-5 border-b border-neutral-100">
        <h3 class="text-base font-semibold text-neutral-800">Recent Projects</h3>
        <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-neutral-600 hover:text-neutral-800 transition-colors">
            View All
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
    </div>

    @if(empty($recentProjects))
        <div class="text-center py-16 px-4">
            <div class="w-16 h-16 bg-neutral-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-neutral-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            </div>
            <p class="text-sm font-medium text-neutral-700">No projects found</p>
            <p class="text-xs text-neutral-400 mt-1">Start by creating a new project.</p>
            <a href="{{ route('projects.create') }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2 text-xs font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition-colors">
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                New Project
            </a>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-neutral-50 border-b border-neutral-200">
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-neutral-500 uppercase tracking-wider">Project Name</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-neutral-500 uppercase tracking-wider">Project Code</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-neutral-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold text-neutral-500 uppercase tracking-wider">Deadline</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @foreach($recentProjects as $p)
                    @php
                        $projStatus = ucfirst(strtolower($p['status'] ?? 'Created'));
                        $statusClasses = match(strtoupper($p['status'] ?? '')) {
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
                        <td class="px-5 py-3.5 text-neutral-700">{{ $p['sub_account_code_desc'] ?? $p['client_name'] ?? ($p['sub_acc_id'] ?? 'N/A') }}</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex px-2.5 py-1 text-xs font-semibold rounded-full whitespace-nowrap {{ $statusClasses }}">{{ $projStatus }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-neutral-500">{{ $p['due_date'] ?? $p['start_date'] ?? 'N/A' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@push('scripts')
<script>
(function() {
    @php
        $prodLabels = $productionData['labels'] ?? ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
        $prodCompleted = $productionData['completed'] ?? [0,0,0,0,0,0,0];
        $prodInprogress = $productionData['inprogress'] ?? [0,0,0,0,0,0,0];
        $prodPlanned = $productionData['planned'] ?? [0,0,0,0,0,0,0];
        $effMonths = $machineEfficiency['months'] ?? ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        $effData = $machineEfficiency['efficiency'] ?? [92,88,95,91,89,94,97,93,90,96,92,95];
    @endphp
    function registerAll(Alpine) {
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
                        series: [
                            { name: 'Completed', data: completed, color: '#1a1a1a' },
                            { name: 'In Progress', data: inprogress, color: '#525252' },
                            { name: 'Planned', data: planned, color: '#d6d6d6' },
                        ],
                        chart: { type: 'bar', height: '100%', stacked: true, toolbar: { show: false }, fontFamily: 'Inter, system-ui, sans-serif', foreColor: '#6b6b6b', animations: { enabled: true, easing: 'easeinout', speed: 800 } },
                        plotOptions: { bar: { horizontal: false, borderRadius: 8, borderRadiusApplication: 'end', columnWidth: '55%' } },
                        dataLabels: { enabled: false },
                        stroke: { width: 0 },
                        grid: { borderColor: '#ebebeb', strokeDashArray: 4, xaxis: { lines: { show: false } } },
                        xaxis: { categories: labels },
                        yaxis: { title: { text: 'Units' }, labels: { style: { colors: '#6b6b6b' } } },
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
                        colors: ['#525252', '#1a1a1a', '#8a8a8a', '#d6d6d6'],
                        chart: { type: 'donut', height: '100%', fontFamily: 'Inter, system-ui, sans-serif' },
                        plotOptions: { pie: { donut: { size: '70%', labels: { show: true, total: { show: true, label: 'Total Projects', fontSize: '13px', fontWeight: 600, color: '#6b6b6b', formatter: function() { return '{{ $totalProj }}'; } }, value: { fontSize: '24px', fontWeight: 700, color: '#141414' } } } } },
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
                        chart: { type: 'area', height: '100%', toolbar: { show: false }, fontFamily: 'Inter, system-ui, sans-serif', foreColor: '#8a8a8a' },
                        dataLabels: { enabled: false },
                        stroke: { curve: 'smooth', width: 3, colors: ['#1a1a1a'] },
                        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.25, opacityTo: 0.02, stops: [0, 100], colorStops: [{ offset: 0, color: '#1a1a1a', opacity: 0.25 }, { offset: 100, color: '#1a1a1a', opacity: 0.02 }] } },
                        grid: { borderColor: '#ebebeb', strokeDashArray: 4 },
                        xaxis: { categories: effMonths, labels: { style: { colors: '#8a8a8a' } } },
                        yaxis: { min: 80, max: 100, tickAmount: 4, labels: { formatter: function(val) { return val + '%'; }, style: { colors: '#8a8a8a' } } },
                        tooltip: { y: { formatter: function(val) { return val + '%'; } } }
                    };
                    this.chart = new ApexCharts(el, options);
                    this.chart.render();
                },
                destroy: function() { if (this.chart) { this.chart.destroy(); this.chart = null; } }
            };
        });
    }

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

    if (typeof Alpine !== 'undefined') {
        registerAll(Alpine);
    } else {
        (window.__alpineDataQueue = window.__alpineDataQueue || []).push(registerAll);
    }
})();
</script>
@endpush

@endsection
