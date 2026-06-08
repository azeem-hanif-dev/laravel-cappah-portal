@extends('components.layouts.app')

@section('content')
    @section('title', 'Machine Overview')
    <div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('machines.index') }}" class="text-surface-400 hover:text-primary-500">Machines</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Overview</span></div>
    <h1 class="text-2xl font-bold text-surface-900 mb-6">Machine Overview</h1>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <x-card><x-slot name="header">Efficiency by Machine</x-slot><div x-data x-init="new ApexCharts($el,{series:[{data:[95,92,88,98,91,97,94]}],chart:{type:'bar',height:300,fontFamily:'Inter,system-ui,sans-serif',foreColor:'#94a3b8'},plotOptions:{bar:{borderRadius:6,distributed:true}},colors:['#6366f1','#10b981','#f59e0b','#10b981','#f59e0b','#10b981','#10b981'],xaxis:{categories:['CNC#14','IM#08','LC#03','AR#21','HP#05','CS#02','WU#11']},dataLabels:{enabled:false},grid:{borderColor:'#f1f5f9'}}).render()" class="h-[300px]"></div></x-card>
        <x-card><x-slot name="header">Machine Status Distribution</x-slot><div x-data x-init="new ApexCharts($el,{series:[128,10,4],labels:['Running','Maintenance','Offline'],colors:['#10b981','#f59e0b','#ef4444'],chart:{type:'donut',height:300,fontFamily:'Inter,system-ui,sans-serif'},plotOptions:{pie:{donut:{size:'65%',labels:{show:true,total:{show:true,label:'Total',fontSize:'13px',fontWeight:600}}}}},stroke:{width:0},legend:{show:false},dataLabels:{enabled:false}}).render()" class="h-[300px]"></div></x-card>
    </div>

@endsection
