@extends('components.layouts.app')

@section('content')
    @section('title', 'Shipment Reports')<h1 class="text-2xl font-bold text-surface-900 mb-6">Shipment Reports</h1>
    <x-card><x-slot name="header">Monthly Shipment Volume</x-slot><div x-data x-init="new ApexCharts($el,{series:[{name:'Shipments',data:[45,52,48,55,60,58]}],chart:{type:'bar',height:300,fontFamily:'Inter,system-ui,sans-serif'},plotOptions:{bar:{borderRadius:8}},colors:['#8b5cf6'],grid:{borderColor:'#f1f5f9',strokeDashArray:4},xaxis:{categories:['Jan','Feb','Mar','Apr','May','Jun']}}).render()" class="h-[300px]"></div></x-card>

@endsection
