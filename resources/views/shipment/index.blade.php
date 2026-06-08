@extends('components.layouts.app')

@section('content')
    @section('title', 'Shipments')<div class="flex items-center justify-between mb-6"><div><h1 class="text-2xl font-bold text-surface-900">Shipments</h1><p class="text-sm text-surface-500 mt-1">Track outgoing shipments and logistics</p></div><x-button variant="primary" size="sm" icon="plus">New Shipment</x-button></div>
    <x-card padding="p-0"><x-data-table :headers="['tracking'=>'Tracking #','customer'=>'Customer','destination'=>'Destination','items'=>'Items','status'=>'Status','eta'=>'ETA']" :rows="[['tracking'=>'TRK-4501','customer'=>'TechCorp Ltd','destination'=>'New York, NY','items'=>'250','status'=>'In Transit','eta'=>'Jun 05'],['tracking'=>'TRK-4500','customer'=>'IndustriMax','destination'=>'Chicago, IL','items':'120','status'=>'Delivered','eta'=>'May 30'],['tracking'=>'TRK-4499','customer'=>'MegaBuild','destination'=>'Houston, TX','items':'500','status'=>'Processing','eta'=>'Jun 08']]"/></x-card>

@endsection
