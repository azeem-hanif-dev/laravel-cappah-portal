@extends('components.layouts.app')

@section('title', 'Material Consumption')

@section('content')
@php
    $project = $project ?? null;
    $materials = $materials ?? [];
    $totalCost = $totalCost ?? 0;
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('projects.show', $project['project_id'] ?? 0) }}" class="text-surface-400 hover:text-primary-500 transition-colors">{{ $project['sub_acc_id'] ?? 'Project' }}</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Material</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Material Consumption</h1>
        <p class="text-sm text-surface-500 mt-1">Track materials consumed by {{ $project['sub_acc_id'] ?? 'this project' }}</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus" @click="$refs.addMaterialModal.open = true">Add Material</x-button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-6">
    <x-stat-card title="Total Cost" :value="'Rs. ' . number_format($totalCost)" icon="shopping-cart" color="warning" />
    <x-stat-card title="Total Items" :value="count($materials)" icon="package" color="primary" />
    <x-stat-card title="Avg Cost/Item" :value="count($materials) > 0 ? 'Rs. ' . number_format($totalCost / count($materials)) : 'Rs. 0'" icon="bar-chart-2" color="info" />
</div>

<x-card padding="p-0" class="overflow-hidden">
    <x-data-table
        :headers="[
            'item' => 'Item',
            'description' => 'Description',
            'quantity' => 'Quantity',
            'value' => 'Value',
            'mir_number' => 'MIR Number',
            'date' => 'Date',
        ]"
        :rows="collect($materials)->map(function($m) {
            return [
                'item' => $m['item'] ?? $m['item_name'] ?? 'N/A',
                'description' => $m['description'] ?? 'N/A',
                'quantity' => $m['quantity'] ?? '0',
                'value' => 'Rs. ' . number_format($m['value'] ?? $m['cost'] ?? 0),
                'mir_number' => $m['mir_number'] ?? $m['mir_no'] ?? 'N/A',
                'date' => $m['date'] ?? $m['consumption_date'] ?? 'N/A',
            ];
        })->toArray()"
    />
</x-card>

<div class="mt-6 flex justify-end gap-4 p-6 bg-white rounded-2xl border border-surface-200/60 shadow-sm">
    <div class="text-right">
        <p class="text-sm text-surface-500">Total Material Cost</p>
        <p class="text-xl font-bold text-surface-900">Rs. {{ number_format($totalCost) }}</p>
    </div>
</div>

<x-modal id="addMaterialModal" title="Add Material" size="lg" x-ref="addMaterialModal">
    <form method="POST" action="{{ route('projects.material.store', $project['project_id'] ?? 0) }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-form-input label="Item" name="item_name" placeholder="Enter item name" required />
            <x-form-input label="MIR Number" name="mir_number" placeholder="Enter MIR number" />
        </div>
        <x-form-input label="Description" name="description" type="textarea" placeholder="Enter description" />
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-form-input label="Quantity" name="quantity" type="number" placeholder="0" step="0.01" />
            <x-form-input label="Value" name="value" type="number" placeholder="0.00" step="0.01" />
            <x-form-input label="Date" name="consumption_date" type="date" :value="date('Y-m-d')" />
        </div>
        <div class="flex justify-end gap-3 pt-2">
            <x-button variant="outline" size="sm" type="button" @click="$refs.addMaterialModal.open = false">Cancel</x-button>
            <x-button variant="primary" size="sm" type="submit" icon="plus">Add Material</x-button>
        </div>
    </form>
</x-modal>

@endsection
