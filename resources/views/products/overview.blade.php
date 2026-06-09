@extends('components.layouts.app')

@section('title', 'Product Overview')

@section('content')

@php
    $deptProducts = $deptProducts ?? [];
    $totalProducts = array_sum(array_column($deptProducts, 'product_count'));
    $deptLabels = array_column($deptProducts, 'dept_desc');
    $deptCounts = array_map('intval', array_column($deptProducts, 'product_count'));
    $deptColors = ['#6366f1', '#10b981', '#f59e0b', '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316'];
@endphp

<h1 class="text-2xl font-bold text-surface-900 mb-6">Product Overview</h1>

@if(empty($deptProducts))
    <x-empty-state title="No Product Data" description="No department-wise product data is available." icon="bar-chart" />
@else
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-8">
        <x-card>
            <x-slot name="header">Products by Department</x-slot>
            <div
                x-data="deptProductsChart"
                x-init="init()"
                class="h-[320px]"
            >
                <div id="dept-products-chart" class="w-full h-full"></div>
            </div>
        </x-card>

        <x-card>
            <x-slot name="header">Department Summary</x-slot>
            <div class="space-y-0">
                @foreach($deptProducts as $index => $dp)
                    @php
                        $colorClass = match($index % 5) {
                            0 => 'bg-primary-500',
                            1 => 'bg-success-500',
                            2 => 'bg-warning-500',
                            3 => 'bg-info-500',
                            default => 'bg-violet-500',
                        };
                    @endphp
                    <div class="flex items-center justify-between py-3.5 border-b border-surface-100 last:border-0">
                        <div class="flex items-center gap-3">
                            <span class="w-2.5 h-2.5 rounded-full {{ $colorClass }}"></span>
                            <span class="text-sm text-surface-700">{{ $dp['dept_desc'] ?? 'Unknown' }}</span>
                        </div>
                        <span class="text-sm font-semibold text-surface-800">{{ $dp['product_count'] ?? 0 }}</span>
                    </div>
                @endforeach
                <div class="flex items-center justify-between py-3.5 bg-surface-50 -mx-6 px-6 rounded-b-lg mt-2">
                    <span class="text-sm font-semibold text-surface-700">Total</span>
                    <span class="text-sm font-bold text-surface-900">{{ $totalProducts }}</span>
                </div>
            </div>
        </x-card>
    </div>
@endif

@push('scripts')
<script>
(function() {
    function registerCharts(Alpine) {
        Alpine.data('deptProductsChart', function() {
            return {
                chart: null,
                init: function() {
                    if (this.chart) { this.chart.destroy(); }
                    var el = this.$el.querySelector('#dept-products-chart');
                    if (!el) return;
                    this.chart = new ApexCharts(el, {
                        series: [{ data: @json($deptCounts) }],
                        chart: {
                            type: 'bar',
                            height: '100%',
                            fontFamily: 'Inter, system-ui, sans-serif',
                            foreColor: '#94a3b8',
                            toolbar: { show: false }
                        },
                        plotOptions: {
                            bar: {
                                horizontal: true,
                                borderRadius: 8,
                                distributed: true,
                                barHeight: '50%'
                            }
                        },
                        colors: @json($deptColors),
                        xaxis: {
                            categories: @json($deptLabels),
                            labels: { style: { fontSize: '12px' } }
                        },
                        dataLabels: { enabled: false },
                        grid: {
                            borderColor: '#f1f5f9',
                            strokeDashArray: 4,
                            xaxis: { lines: { show: true } },
                            yaxis: { lines: { show: false } }
                        }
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
