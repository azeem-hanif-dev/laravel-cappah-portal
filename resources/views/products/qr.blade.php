@extends('components.layouts.app')

@section('content')
    @section('title', 'QR Codes')<div class="flex items-center justify-between mb-6"><div><h1 class="text-2xl font-bold text-surface-900">QR Code Management</h1><p class="text-sm text-surface-500 mt-1">Generate and manage product QR codes</p></div><x-button variant="primary" size="sm" icon="plus">Generate QR</x-button></div>
    <x-card padding="p-0"><x-data-table :headers="['product'=>'Product','sku'=>'SKU','qr'=>'QR Code','generated'=>'Generated','scans'=>'Total Scans']" :rows="[['product'=>'Widget Pro','sku'=>'WP-001','qr'=>'QR-WP001','generated'=>'May 15, 2026','scans'=>'1,250'],['product'=>'Housing V2','sku'=>'HV-002','qr'=>'QR-HV002','generated'=>'May 10, 2026','scans':'890'],['product'=>'Bottle 500ml','sku'=>'BT-500','qr'=>'QR-BT500','generated'=>'Apr 28, 2026','scans':'3,400']]"/></x-card>

@endsection
