@extends('components.layouts.app')

@section('title', 'Production Completion')

@section('content')

@php
    $completions = $completions ?? [];
    $fromDate = $fromDate ?? '';
    $toDate = $toDate ?? '';
    $totalQty = $totalQty ?? 0;
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('production.index') }}" class="text-surface-400 hover:text-teal-600 transition-colors">Production</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Completion</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Production Completion</h1>
        <p class="text-sm text-surface-500 mt-1">Track completed production entries by department</p>
    </div>
</div>

{{-- Date Range Filter --}}
<div class="mb-6">
    <form method="GET" action="{{ route('production.completion') }}" class="flex flex-wrap items-end gap-4">
        <div class="w-full sm:w-48">
            <x-form-input label="From Date" name="from_date" type="date" :value="$fromDate" />
        </div>
        <div class="w-full sm:w-48">
            <x-form-input label="To Date" name="to_date" type="date" :value="$toDate" />
        </div>
        <div class="flex items-center gap-2">
            <x-button variant="primary" size="sm" type="submit" icon="filter">Apply Filter</x-button>
            @if($fromDate !== '' || $toDate !== '')
                <a href="{{ route('production.completion') }}" class="inline-flex items-center justify-center gap-2 font-semibold rounded-xl transition-all duration-200 text-sm px-3.5 py-2 text-surface-600 hover:bg-surface-100 hover:text-surface-800">
                    Clear
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Totals Row --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
    <x-stat-card title="Total Completed" value="{{ count($completions) }}" icon="check-circle" color="success" />
    <x-stat-card title="Total Quantity" value="{{ number_format((float)$totalQty) }}" icon="layers" color="primary" />
    <x-stat-card title="Date Range" value="{{ $fromDate ?: 'Any' }} ~ {{ $toDate ?: 'Any' }}" icon="calendar" color="info" />
</div>

{{-- Completion Table --}}
<x-card padding="p-0" class="overflow-hidden">
    @if(empty($completions))
        <x-empty-state title="No Completion Data" message="No production completion records found for the selected date range." />
    @else
        <x-data-table
            :searchable="true"
            :headers="[
                'dept' => 'Department',
                'prod_order' => 'Order No',
                'item' => 'Item',
                'qty' => 'Qty',
                'date' => 'Date',
            ]"
            :rows="collect($completions)->map(function($c) {
                return [
                    'dept' => $c['dept_desc'] ?? ($c['dept_name'] ?? ($c['dept_id'] ?? 'N/A')),
                    'prod_order' => $c['production_order_no'] ?? ($c['order_no'] ?? ($c['production_order_id'] ?? 'N/A')),
                    'item' => $c['item_desc'] ?? ($c['item_code'] ?? ($c['item_id'] ?? 'N/A')),
                    'qty' => $c['qty'] ?? ($c['quantity'] ?? ($c['total_qty'] ?? '0')),
                    'date' => $c['received_date'] ?? ($c['completion_date'] ?? ($c['production_date'] ?? 'N/A')),
                ];
            })->toArray()"
        />

        {{-- Totals Footer Row --}}
        <div class="border-t border-surface-200 bg-surface-50/80 px-6 py-4">
            <div class="flex items-center justify-between text-sm font-semibold">
                <span class="text-surface-500">Total</span>
                <div class="flex items-center gap-8">
                    <span class="text-surface-400">{{ count($completions) }} entries</span>
                    <span class="text-teal-700">{{ number_format((float)$totalQty) }} units</span>
                </div>
            </div>
        </div>
    @endif
</x-card>

@endsection
