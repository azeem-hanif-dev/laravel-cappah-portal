@extends('components.layouts.app')

@section('content')
    @section('title', 'Product Overview')<h1 class="text-2xl font-bold text-surface-900 mb-6">Product Overview</h1><div class="grid grid-cols-1 md:grid-cols-2 gap-5"><x-card><x-slot name="header">Top Selling Products</x-slot><div x-data x-init="new ApexCharts($el,{series:[{data:[1250,890,580,340,210]}],chart:{type:'bar',height:300,fontFamily:'Inter,system-ui,sans-serif'},plotOptions:{bar:{horizontal:true,borderRadius:8,distributed:true}},colors:['#6366f1','#10b981','#f59e0b','#3b82f6','#8b5cf6'],xaxis:{categories:['Widget Pro','Housing V2','Bottle 500ml','Seal Ring','Gasket Set']},dataLabels:{enabled:false},grid:{borderColor:'#f1f5f9'}}).render()" class="h-[300px]"></div></x-card><x-card><x-slot name="header">Category Distribution</x-slot><div x-data x-init="new ApexCharts($el,{series:[42,28,18,12],labels:['Widgets','Housing','Containers','Seals'],colors:['#6366f1','#10b981','#f59e0b','#3b82f6'],chart:{type:'donut',height:300},stroke:{width:0},legend:{show:false}}).render()" class="h-[300px]"></div></x-card></div>

@endsection
