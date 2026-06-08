@extends('components.layouts.app')

@section('content')
    @section('title', 'Production Completion')<h1 class="text-2xl font-bold text-surface-900 mb-6">Production Completion</h1>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5"><x-card><x-slot name="header">Completion Rate</x-slot><div x-data x-init="new ApexCharts($el,{series:[{name:'Target',data:[100,100,100,100,100,100]},{name:'Actual',data:[95,102,98,105,97,101]}],chart:{type:'radar',height:350},colors:['#e2e8f0','#6366f1'],stroke:{width:2},markers:{size:4},xaxis:{categories:['Line A','Line B','Line C','Line D','Line E','Line F']}}).render()" class="h-[350px]"></div></x-card><x-card><x-slot name="header">Department Completion</x-slot><x-data-table :headers="['dept'=>'Department','target'=>'Target','actual'=>'Actual','rate'=>'Rate']" :rows="[['dept'=>'Assembly','target'=>'5,000','actual'=>'4,850','rate'=>'97%'],['dept'=>'Packaging','target'=>'8,000','actual'=>'8,100','rate'=>'101%'],['dept'=>'QC','target'=>'5,000','actual':'4,920','rate'=>'98%']]"/></x-card></div>

@endsection
