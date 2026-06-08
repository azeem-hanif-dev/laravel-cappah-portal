@extends('components.layouts.app')

@section('content')
    @section('title', 'Production')<h1 class="text-2xl font-bold text-surface-900 mb-6">Production Overview</h1>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <x-stat-card title="Daily Output" value="12,450" icon="layers" color="primary" trend="5"/>
        <x-stat-card title="Efficiency Rate" value="94.2%" icon="trending-up" color="success" trend="2.1"/>
        <x-stat-card title="Defect Rate" value="1.8%" icon="alert-triangle" color="warning" trend="-0.3"/>
        <x-stat-card title="Downtime" value="2.4h" icon="clock" color="danger" trend="-0.5"/>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5"><x-card><x-slot name="header">Production Output</x-slot><div x-data x-init="new ApexCharts($el,{series:[{name:'Output',data:[12000,12500,11800,13000,12200,12450]}],chart:{type:'bar',height:320,fontFamily:'Inter,system-ui,sans-serif',foreColor:'#94a3b8'},plotOptions:{bar:{borderRadius:8}},colors:['#6366f1'],grid:{borderColor:'#f1f5f9',strokeDashArray:4},xaxis:{categories:['Mon','Tue','Wed','Thu','Fri','Sat']}}).render()" class="h-[320px]"></div></x-card><x-card><x-slot name="header">Line Status</x-slot><div x-data x-init="new ApexCharts($el,{series:[92,5,3],labels:['Running','Idle','Stopped'],colors:['#10b981','#f59e0b','#ef4444'],chart:{type:'donut',height:320},stroke:{width:0},legend:{show:false}}).render()" class="h-[320px]"></div></x-card></div>

@endsection
