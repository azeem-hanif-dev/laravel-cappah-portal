@extends('components.layouts.app')

@section('title', 'Purchase Indents')

@section('content')
@php
    $project = $project ?? null;
    $indents = $indents ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('projects.show', $project['project_id'] ?? 0) }}" class="text-surface-400 hover:text-primary-500 transition-colors">{{ $project['sub_acc_id'] ?? 'Project' }}</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Purchase Indents</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Purchase Indents</h1>
        <p class="text-sm text-surface-500 mt-1">Purchase indent records for {{ $project['sub_acc_id'] ?? 'this project' }}</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus" href="{{ route('projects.purchase.create', $project['project_id'] ?? 0) }}">Add Indent</x-button>
</div>

<x-card padding="p-0" class="overflow-hidden">
    <x-data-table
        :headers="[
            'item' => 'Item',
            'indent_quantity' => 'Indent Qty',
            'date' => 'Date',
            'remarks' => 'Remarks',
        ]"
        :rows="collect($indents)->map(function($i) {
            return [
                'item' => $i['item'] ?? $i['item_name'] ?? 'N/A',
                'indent_quantity' => $i['indent_quantity'] ?? $i['quantity'] ?? '0',
                'date' => $i['date'] ?? $i['indent_date'] ?? 'N/A',
                'remarks' => $i['remarks'] ?? '—',
            ];
        })->toArray()"
    />
</x-card>

@if(empty($indents))
    <div class="mt-6">
        <x-empty-state icon="shopping-cart" title="No purchase indents" description="No purchase indents have been created for this project yet." :action-label="'Create Indent'" :action-url="route('projects.purchase.create', $project['project_id'] ?? 0)" />
    </div>
@endif

@endsection
