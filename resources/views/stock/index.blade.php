@extends('components.layouts.app')

@section('title', 'Stock Inventory')

@section('content')

@php
    $items = $items ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('dashboard') }}" class="text-surface-400 hover:text-teal-600 transition-colors">Dashboard</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Stock</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Stock Inventory</h1>
        <p class="text-sm text-surface-500 mt-1">Inventory items with current stock quantities</p>
    </div>
</div>

{{-- Stats --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
    <x-stat-card title="Total Items" value="{{ count($items) }}" icon="package" color="primary" />
    <x-stat-card
        title="Total Stock"
        value="{{ number_format(array_sum(array_map(fn($i) => floatval($i['stock'] ?? 0), $items))) }}"
        icon="layers"
        color="success"
    />
    <x-stat-card title="Active Items" value="{{ count($items) }}" icon="check-circle" color="info" />
</div>

{{-- Data Table --}}
<x-card padding="p-0" class="overflow-hidden">
    @if(empty($items))
        <x-empty-state title="No Stock Items" message="No inventory items found in the system." />
    @else
        <x-data-table
            :searchable="true"
            :headers="[
                'item_code' => 'Item Code',
                'item_desc' => 'Item Description',
                'uom' => 'UOM',
                'stock' => 'Stock Qty',
            ]"
            :rows="collect($items)->map(function($item) {
                return [
                    'item_code' => $item['item_code'] ?? 'N/A',
                    'item_desc' => $item['item_desc'] ?? 'N/A',
                    'uom' => $item['uom'] ?? 'N/A',
                    'stock' => number_format(floatval($item['stock'] ?? 0), 2),
                ];
            })->toArray()"
        />
    @endif
</x-card>

@endsection
