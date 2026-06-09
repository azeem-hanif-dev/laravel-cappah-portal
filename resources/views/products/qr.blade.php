@extends('components.layouts.app')

@section('title', 'QR Codes')

@section('content')

@php
    $qrCodes = $qrCodes ?? [];
    $qrItems = $qrItems ?? [];
@endphp

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">QR Code Management</h1>
        <p class="text-sm text-surface-500 mt-1">Generate and manage product QR codes</p>
    </div>
    <x-button variant="primary" size="sm" icon="plus">Generate QR</x-button>
</div>

<x-card padding="p-0" class="overflow-hidden">
    @if(empty($qrCodes))
        <x-empty-state title="No QR Codes" description="No QR codes have been generated yet." icon="qr-code" />
    @else
        <x-data-table
            :headers="[
                'qr_id' => 'QR ID',
                'product_id' => 'Product ID',
                'item_code' => 'Item Code',
                'mold_id' => 'Mold ID',
                'created_date' => 'Created',
            ]"
            :rows="
                collect($qrCodes)->map(function($q) {
                    $created = $q['creation_date'] ?? $q['created_date'] ?? $q['qr_date'] ?? '';
                    return [
                        'qr_id' => $q['qr_id'] ?? 'N/A',
                        'product_id' => $q['product_id'] ?? 'N/A',
                        'item_code' => $q['item_code'] ?? ($q['item_id'] ?? 'N/A'),
                        'mold_id' => $q['mold_id'] ?? 'N/A',
                        'created_date' => $created ? (is_string($created) ? substr($created, 0, 10) : $created) : 'N/A',
                    ];
                })->toArray()
            "
        />
    @endif
</x-card>

@if(!empty($qrItems))
<x-card padding="p-0" class="overflow-hidden mt-6">
    <div class="px-6 py-4 border-b border-surface-100">
        <h3 class="text-base font-semibold text-surface-800">QR Mold Items</h3>
    </div>
    <x-data-table
        :headers="[
            'parame_id' => 'ID',
            'item_code' => 'Item Code',
            'item_desc' => 'Description',
            'machine_id' => 'Machine ID',
            'mold_id' => 'Mold ID',
        ]"
        :rows="
            collect($qrItems)->map(function($qi) {
                return [
                    'parame_id' => $qi['parame_id'] ?? 'N/A',
                    'item_code' => $qi['item_code'] ?? 'N/A',
                    'item_desc' => $qi['item_desc'] ?? 'N/A',
                    'machine_id' => $qi['machine_id'] ?? 'N/A',
                    'mold_id' => $qi['mold_id'] ?? 'N/A',
                ];
            })->toArray()
        "
    />
</x-card>
@endif

@endsection
