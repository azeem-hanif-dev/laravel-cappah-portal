@extends('components.layouts.app')

@section('title', 'Products')

@section('content')

@php
    $products = $products ?? [];
    $stats = $stats ?? ['total' => 0];
@endphp

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Products</h1>
        <p class="text-sm text-surface-500 mt-1">Manage product catalog and inventory</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus" href="{{ route('products.create') }}">Add Product</x-button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
    <x-stat-card title="Total Products" value="{{ $stats['total'] ?? 0 }}" icon="box" color="primary" />
    <x-stat-card title="Active Products" value="{{ $stats['active'] ?? 0 }}" icon="check-circle" color="success" />
    <x-stat-card title="Departments" value="{{ $stats['departments'] ?? 0 }}" icon="building" color="info" />
</div>

<x-card padding="p-0" class="overflow-hidden">
    @if(empty($products))
        <x-empty-state title="No Products Found" description="No products have been registered yet. Start by adding your first product." icon="box" />
    @else
        <x-data-table
            :headers="[
                'product_id' => 'ID',
                'item_id' => 'Item ID',
                'department_name' => 'Department',
                'mold_name' => 'Mold',
                'type' => 'Type',
            ]"
            :rows="
                collect($products)->map(function($p) {
                    return [
                        'product_id' => $p['product_id'] ?? 'N/A',
                        'item_id' => $p['item_id'] ?? $p['item_desc'] ?? 'N/A',
                        'department_name' => $p['department_name'] ?? ($p['department_id'] ?? 'Unassigned'),
                        'mold_name' => $p['mold_name'] ?? ($p['product_mold'] ?? 'N/A'),
                        'type' => ucfirst(strtolower($p['type'] ?? 'Finished')),
                    ];
                })->toArray()
            "
        />
    @endif
</x-card>

@endsection
