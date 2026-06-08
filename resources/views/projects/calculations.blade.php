@extends('components.layouts.app')

@section('title', 'Project Calculations')

@section('content')
@php
    $project = $project ?? null;
    $calculations = $calculations ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('projects.show', $project['project_id'] ?? 0) }}" class="text-surface-400 hover:text-primary-500 transition-colors">{{ $project['sub_acc_id'] ?? 'Project' }}</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Calculations</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Calculations</h1>
        <p class="text-sm text-surface-500 mt-1">Manage calculations for {{ $project['sub_acc_id'] ?? 'this project' }}</p>
    </div>
    @php
        $totalAmount = collect($calculations)->sum(function($c) {
            return floatval($c['amount'] ?? 0);
        });
    @endphp
    <x-button variant="primary" size="sm" icon="plus" @click="$refs.addCalcModal.open = true">Add Calculation</x-button>
</div>

<x-card padding="p-0" class="overflow-hidden">
    <x-data-table
        :headers="[
            'description' => 'Description',
            'amount' => 'Amount',
            'date' => 'Date',
        ]"
        :rows="collect($calculations)->map(function($c) {
            return [
                'description' => $c['description'] ?? 'N/A',
                'amount' => 'Rs. ' . number_format($c['amount'] ?? 0),
                'date' => $c['date'] ?? $c['calculation_date'] ?? 'N/A',
            ];
        })->toArray()"
    />
</x-card>

<div class="mt-6 flex justify-end gap-4 p-6 bg-white rounded-2xl border border-surface-200/60 shadow-sm">
    <div class="text-right">
        <p class="text-sm text-surface-500">Total Amount</p>
        <p class="text-xl font-bold text-surface-900">Rs. {{ number_format($totalAmount) }}</p>
    </div>
</div>

<x-modal id="addCalcModal" title="Add Calculation" size="md" x-ref="addCalcModal">
    <form method="POST" action="{{ route('projects.calculations.store', $project['project_id'] ?? 0) }}" class="space-y-4">
        @csrf
        <x-form-input label="Description" name="description" type="textarea" placeholder="Enter calculation description" required />
        <x-form-input label="Amount" name="amount" type="number" placeholder="0.00" required step="0.01" />
        <x-form-input label="Date" name="calculation_date" type="date" :value="date('Y-m-d')" required />
        <div class="flex justify-end gap-3 pt-2">
            <x-button variant="outline" size="sm" type="button" @click="$refs.addCalcModal.open = false">Cancel</x-button>
            <x-button variant="primary" size="sm" type="submit" icon="plus">Add Calculation</x-button>
        </div>
    </form>
</x-modal>

@endsection
