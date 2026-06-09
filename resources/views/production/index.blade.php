@extends('components.layouts.app')

@section('title', 'Production')

@section('content')

@php
    $productionData = $productionData ?? [];
    $orders = $orders ?? [];
    $stats = $stats ?? ['total_orders' => 0, 'active_orders' => 0, 'total_production' => 0];
    $departments = $departments ?? [];
    $selectedDepartment = request()->input('department', '');
@endphp

<h1 class="text-2xl font-bold text-surface-900 mb-6">Production Overview</h1>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <x-stat-card
        title="Total Orders"
        value="{{ $stats['total_orders'] ?? 0 }}"
        icon="shopping-cart"
        color="primary"
    />
    <x-stat-card
        title="Active Orders"
        value="{{ $stats['active_orders'] ?? 0 }}"
        icon="check-circle"
        color="success"
    />
    <x-stat-card
        title="Production Entries"
        value="{{ $stats['total_production'] ?? 0 }}"
        icon="layers"
        color="warning"
    />
    <x-stat-card
        title="Pending Orders"
        value="{{ ($stats['total_orders'] ?? 0) - ($stats['active_orders'] ?? 0) }}"
        icon="clock"
        color="info"
    />
</div>

@if(!empty($departments))
<div class="mb-5">
    <form method="GET" action="{{ route('production.index') }}" class="flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-64">
            <label class="block text-xs font-medium text-surface-400 uppercase tracking-wider mb-1.5">Department</label>
            <select name="department" class="w-full px-3 py-2.5 text-sm bg-white border border-surface-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-300 transition-all" onchange="this.form.submit()">
                <option value="">All Departments</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept['dept_id'] ?? '' }}" {{ $selectedDepartment === ($dept['dept_id'] ?? '') ? 'selected' : '' }}>
                        {{ $dept['dept_desc'] ?? 'N/A' }}
                    </option>
                @endforeach
            </select>
        </div>
        @if($selectedDepartment !== '')
            <a href="{{ route('production.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-sm font-medium text-surface-600 hover:text-surface-800 hover:bg-surface-100 rounded-xl transition-colors">
                Clear Filter
            </a>
        @endif
    </form>
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-8">
    @php
        $prodLabels = [];
        $deptQtyData = [];
        $poQtyData = [];
        foreach ($productionData as $pd) {
            $date = substr($pd['received_date'] ?? '', 0, 10);
            if (!in_array($date, $prodLabels)) {
                $prodLabels[] = $date;
                $deptQtyData[] = intval($pd['dept_qty'] ?? $pd['qty'] ?? 0);
                $poQtyData[] = intval($pd['po_qty'] ?? 0);
            }
        }
        if (empty($prodLabels)) {
            $prodLabels = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
            $deptQtyData = [0,0,0,0,0,0,0];
            $poQtyData = [0,0,0,0,0,0,0];
        }
    @endphp

    <x-card>
        <x-slot name="header">Production Output</x-slot>
        <div x-data="productionOutputChart" x-init="init()" class="h-[320px]">
            <div id="production-output-chart" class="w-full h-full"></div>
        </div>
    </x-card>

    <x-card>
        <x-slot name="header">Order Status</x-slot>
        <div x-data="orderStatusChart" x-init="init()" class="h-[320px]">
            <div id="order-status-chart" class="w-full h-full"></div>
        </div>
    </x-card>
</div>

<x-card padding="p-0" class="overflow-hidden">
    <div class="flex items-center justify-between px-6 py-5 border-b border-surface-100">
        <h3 class="text-base font-semibold text-surface-800">Production Orders</h3>
        <x-button variant="ghost" size="sm" icon="arrow-right" href="{{ route('production.planning') }}">View Planning</x-button>
    </div>
    @if(empty($orders))
        <x-empty-state title="No Orders" description="No production orders found." icon="shopping-cart" />
    @else
        <x-data-table
            :headers="[
                'order_no' => 'Order #',
                'status' => 'Status',
                'branch_id' => 'Branch',
            ]"
            :rows="
                collect($orders)->map(function($o) {
                    return [
                        'order_no' => $o['production_order_no'] ?? ('PO-' . ($o['production_order_id'] ?? 'N/A')),
                        'status' => ucfirst(strtolower($o['status'] ?? 'Unknown')),
                        'branch_id' => $o['branch_id'] ?? 'N/A',
                    ];
                })->toArray()
            "
        />
    @endif
</x-card>

@if(!empty($productionData))
<x-card padding="p-0" class="overflow-hidden mt-6">
    <div class="flex items-center justify-between px-6 py-5 border-b border-surface-100">
        <h3 class="text-base font-semibold text-surface-800">Recent Production</h3>
    </div>
    <x-data-table
        :headers="[
            'received_date' => 'Date',
            'dept_desc' => 'Department',
            'dept_qty' => 'Dept Qty',
            'po_qty' => 'PO Qty',
        ]"
        :rows="
            collect($productionData)->take(50)->map(function($pd) {
                return [
                    'received_date' => isset($pd['received_date']) ? substr($pd['received_date'], 0, 10) : 'N/A',
                    'dept_desc' => $pd['dept_desc'] ?? 'N/A',
                    'dept_qty' => $pd['dept_qty'] ?? $pd['qty'] ?? '0',
                    'po_qty' => $pd['po_qty'] ?? '0',
                ];
            })->toArray()
        "
    />
</x-card>
@endif

@push('scripts')
<script>
(function() {
    function registerCharts(Alpine) {
        var prodLabels = @json($prodLabels);
        var deptQtyData = @json($deptQtyData);
        var poQtyData = @json($poQtyData);
        var activeOrders = {{ $stats['active_orders'] ?? 0 }};
        var pendingOrders = {{ ($stats['total_orders'] ?? 0) - ($stats['active_orders'] ?? 0) }};

        Alpine.data('productionOutputChart', function() {
            return {
                chart: null,
                init: function() {
                    if (this.chart) { this.chart.destroy(); }
                    var el = this.$el.querySelector('#production-output-chart');
                    if (!el) return;
                    this.chart = new ApexCharts(el, {
                        series: [
                            { name: 'Dept Qty', data: deptQtyData, color: '#6366f1' },
                            { name: 'PO Qty', data: poQtyData, color: '#a5b4fc' }
                        ],
                        chart: {
                            type: 'bar', height: '100%',
                            fontFamily: 'Inter, system-ui, sans-serif',
                            foreColor: '#94a3b8',
                            toolbar: { show: false }
                        },
                        plotOptions: { bar: { borderRadius: 8, columnWidth: '55%' } },
                        dataLabels: { enabled: false },
                        grid: {
                            borderColor: '#f1f5f9',
                            strokeDashArray: 4,
                            xaxis: { lines: { show: false } }
                        },
                        xaxis: { categories: prodLabels },
                        fill: { opacity: 1 },
                        legend: { position: 'top', horizontalAlign: 'right', markers: { radius: 12 } },
                        tooltip: { y: { formatter: function(val) { return val + ' units'; } } }
                    });
                    this.chart.render();
                },
                destroy: function() { if (this.chart) { this.chart.destroy(); this.chart = null; } }
            };
        });

        Alpine.data('orderStatusChart', function() {
            return {
                chart: null,
                init: function() {
                    if (this.chart) { this.chart.destroy(); }
                    var el = this.$el.querySelector('#order-status-chart');
                    if (!el) return;
                    this.chart = new ApexCharts(el, {
                        series: [activeOrders, pendingOrders],
                        labels: ['Active', 'Pending'],
                        colors: ['#10b981', '#f59e0b'],
                        chart: {
                            type: 'donut', height: '100%',
                            fontFamily: 'Inter, system-ui, sans-serif'
                        },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '65%',
                                    labels: {
                                        show: true,
                                        total: {
                                            show: true,
                                            label: 'Total Orders',
                                            fontSize: '13px',
                                            fontWeight: 600,
                                            color: '#64748b'
                                        },
                                        value: {
                                            fontSize: '22px',
                                            fontWeight: 700,
                                            color: '#0f172a'
                                        }
                                    }
                                }
                            }
                        },
                        stroke: { width: 0 },
                        legend: { show: false },
                        dataLabels: { enabled: false }
                    });
                    this.chart.render();
                },
                destroy: function() { if (this.chart) { this.chart.destroy(); this.chart = null; } }
            };
        });
    }

    if (typeof Alpine !== 'undefined') {
        registerCharts(Alpine);
    } else {
        (window.__alpineDataQueue = window.__alpineDataQueue || []).push(registerCharts);
    }
})();
</script>
@endpush

@endsection
