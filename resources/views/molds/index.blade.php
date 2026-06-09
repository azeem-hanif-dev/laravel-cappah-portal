@extends('components.layouts.app')

@section('title', 'Molds')

@section('content')

@php
    $molds = $molds ?? [];
    $stats = $stats ?? ['total' => 0, 'active' => 0, 'inactive' => 0];
@endphp

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Molds</h1>
        <p class="text-sm text-surface-500 mt-1">Manage all mold assets and production tracking</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus" href="{{ route('molds.create') }}">Add Mold</x-button>
</div>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-5 mb-6">
    <x-stat-card
        title="Total Molds"
        value="{{ $stats['total'] ?? 0 }}"
        icon="box"
        color="primary"
    />
    <x-stat-card
        title="Active"
        value="{{ $stats['active'] ?? 0 }}"
        icon="check-circle"
        color="success"
    />
    <x-stat-card
        title="Maintenance"
        value="{{ $stats['maintenance'] ?? 0 }}"
        icon="tool"
        color="warning"
    />
    <x-stat-card
        title="Inactive"
        value="{{ $stats['inactive'] ?? 0 }}"
        icon="x-circle"
        color="danger"
    />
</div>

<x-card padding="p-0" class="overflow-hidden">
    @if(empty($molds))
        <x-empty-state
            title="No Molds Found"
            description="No molds have been registered yet. Start by adding your first mold."
            icon="box"
            :actionUrl="route('molds.create')"
            actionLabel="Add Mold"
        />
    @else
        <x-data-table
            :headers="[
                'id' => 'ID',
                'item_desc' => 'Mold Name',
                'project_name' => 'Project',
                'type' => 'Type',
                'no_of_cavity' => 'Cavities',
                'mold_size' => 'Size',
                'mold_weight' => 'Weight',
                'mold_location' => 'Location',
                'mfg_date' => 'Mfg Date',
            ]"
            :rows="
                collect($molds)->map(function($m) {
                    return [
                        'id' => $m['id'] ?? 'N/A',
                        'item_desc' => $m['item_desc'] ?? ('Mold #' . ($m['id'] ?? 'N/A')),
                        'project_name' => $m['project_name'] ?? ($m['project_id'] ?? 'N/A'),
                        'type' => ucfirst(strtolower($m['type'] ?? 'Active')),
                        'no_of_cavity' => $m['no_of_cavity'] ?? '0',
                        'mold_size' => $m['mold_size'] ?? 'N/A',
                        'mold_weight' => $m['mold_weight'] ?? '0',
                        'mold_location' => $m['mold_location'] ?? 'N/A',
                        'mfg_date' => isset($m['mfg_date']) ? substr($m['mfg_date'], 0, 10) : 'N/A',
                    ];
                })->toArray()
            "
        />
    @endif
</x-card>

@endsection
