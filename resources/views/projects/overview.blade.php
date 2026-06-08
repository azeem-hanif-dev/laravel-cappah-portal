@extends('components.layouts.app')

@section('content')
    @section('title', 'Project Overview')
    <div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500">Projects</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Overview</span></div>
    <h1 class="text-2xl font-bold text-surface-900 mb-6">Project Overview</h1>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <x-card><x-slot name="header">Project Distribution</x-slot><div x-data x-init="new ApexCharts($el,{series:[{data:[24,18,4,2]}],chart:{type:'treemap',height:350},colors:['#6366f1','#10b981','#f59e0b','#ef4444'],dataLabels:{enabled:true,style:{fontSize:'12px'}},plotOptions:{treemap:{distributed:true,enableShades:false}},labels:['In Progress','Completed','On Hold','Delayed']}).render()" class="h-[350px]"></div></x-card>
        <x-card><x-slot name="header">Budget Overview</x-slot><div x-data x-init="new ApexCharts($el,{series:[{name:'Budget',data:[125000,89000,210000,340000,75000]}],chart:{type:'bar',height:350,fontFamily:'Inter,system-ui,sans-serif',foreColor:'#94a3b8'},plotOptions:{bar:{borderRadius:8,horizontal:true}},colors:['#6366f1'],dataLabels:{enabled:false},xaxis:{categories:['Alpha','Beta','Gamma','Delta','Epsilon']},grid:{borderColor:'#f1f5f9'}}).render()" class="h-[350px]"></div></x-card>
    </div>

@endsection
