@extends('components.layouts.app')

@section('content')
    @section('title', 'Molds')
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6"><div><h1 class="text-2xl font-bold text-surface-900">Molds</h1><p class="text-sm text-surface-500 mt-1">Manage all mold assets and production tracking</p></div><x-button variant="primary" size="sm" icon="plus" href="{{ route('molds.create') }}">Add Mold</x-button></div>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-5 mb-6">
        <x-stat-card title="Total Molds" value="86" icon="box" color="primary" />
        <x-stat-card title="Active" value="72" icon="check-circle" color="success" />
        <x-stat-card title="Maintenance" value="8" icon="tool" color="warning" />
        <x-stat-card title="Retired" value="6" icon="x-circle" color="danger" />
    </div>
    <x-card padding="p-0"><x-data-table :headers="['name'=>'Mold Name','type'=>'Type','product'=>'Product','status'=>'Status','cycles'=>'Total Cycles','last_service'=>'Last Service']" :rows="[['name'=>'Injection Mold #A12','type'=>'Injection','product'=>'Widget Pro','status'=>'Active','cycles'=>'125,000','last_service'=>'May 15, 2026'],['name'=>'Die Cast #B07','type'=>'Die Cast','product'=>'Housing V2','status'=>'Active','cycles'=>'89,000','last_service'=>'Apr 28, 2026'],['name'=>'Blow Mold #C03','type'=>'Blow','product'=>'Bottle 500ml','status'=>'Maintenance','cycles'=>'210,000','last_service'=>'Jun 01, 2026'],['name'=>'Compression #D15','type'=>'Compression','product'=>'Seal Ring','status'=>'Retired','cycles'=>'450,000','last_service'=>'Dec 2025']]"/></x-card>

@endsection
