@extends('components.layouts.app')

@section('title', 'Mold Production')

@section('content')

@php
    $molds = $molds ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('molds.index') }}" class="text-surface-400 hover:text-teal-600 transition-colors">Molds</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Production</span>
</div>

<h1 class="text-2xl font-bold text-surface-900 mb-6">Mold Production</h1>

<x-card padding="p-0" class="overflow-hidden">
    @if(empty($molds))
        <x-empty-state
            title="No Production Data"
            description="No mold production records are available at this time."
            icon="tool"
        />
    @else
        <x-data-table
            :headers="[
                'id' => 'ID',
                'item_desc' => 'Mold',
                'project_name' => 'Project',
                'type' => 'Type',
                'no_of_cavity' => 'Cavities',
                'mold_size' => 'Size',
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
                        'mold_location' => $m['mold_location'] ?? 'N/A',
                        'mfg_date' => isset($m['mfg_date']) ? substr($m['mfg_date'], 0, 10) : 'N/A',
                    ];
                })->toArray()
            "
        />
    @endif
</x-card>

@endsection
