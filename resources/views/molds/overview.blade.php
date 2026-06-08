@extends('components.layouts.app')

@section('content')
    @section('title', 'Mold Overview')<div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('molds.index') }}" class="text-surface-400 hover:text-primary-500">Molds</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Overview</span></div><h1 class="text-2xl font-bold text-surface-900 mb-6">Mold Overview</h1>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5"><x-card><x-slot name="header">Mold Type Distribution</x-slot><div x-data x-init="new ApexCharts($el,{series:[35,28,15,8],labels:['Injection','Die Cast','Blow','Compression'],colors:['#6366f1','#10b981','#f59e0b','#ef4444'],chart:{type:'donut',height:300},plotOptions:{pie:{donut:{size:'60%',labels:{show:true,total:{show:true}}}}},stroke:{width:0},legend:{show:false}}).render()" class="h-[300px]"></div></x-card><x-card><x-slot name="header">Cycle Counts</x-slot><div x-data x-init="new ApexCharts($el,{series:[{data:[125000,89000,210000,450000]}],chart:{type:'bar',height:300,fontFamily:'Inter,system-ui,sans-serif'},plotOptions:{bar:{horizontal:true,borderRadius:8}},colors:['#6366f1'],xaxis:{categories:['IM#A12','DC#B07','BM#C03','CM#D15']},dataLabels:{enabled:false},grid:{borderColor:'#f1f5f9'}}).render()" class="h-[300px]"></div></x-card></div>

@endsection
