@extends('components.layouts.app')

@section('content')
    @section('title', 'Mold Details')
    <div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('molds.index') }}" class="text-surface-400 hover:text-primary-500">Molds</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Injection Mold #A12</span></div>
    <div class="flex items-center justify-between mb-6"><div class="flex items-center gap-3"><div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-success-400 to-success-600 flex items-center justify-center"><x-icons.icon name="box" class="w-6 h-6 text-white"/></div><div><h1 class="text-2xl font-bold text-surface-900">Injection Mold #A12</h1><x-badge variant="success" dot>Active</x-badge></div></div><x-button variant="primary" size="sm" icon="edit">Edit</x-button></div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2"><x-card><x-slot name="header">Production History</x-slot><div x-data x-init="new ApexCharts($el,{series:[{name:'Cycles',data:[1200,1350,1100,1400,1250,1300]}],chart:{type:'area',height:300,fontFamily:'Inter,system-ui,sans-serif',foreColor:'#94a3b8'},colors:['#10b981'],stroke:{curve:'smooth',width:3},fill:{type:'gradient',gradient:{shadeIntensity:1,opacityFrom:0.3,opacityTo:0.05}},grid:{borderColor:'#f1f5f9',strokeDashArray:4},xaxis:{categories:['Jan','Feb','Mar','Apr','May','Jun']}}).render()" class="h-[300px]"></div></x-card></div>
        <div><x-card><x-slot name="header">Details</x-slot><dl class="space-y-3 text-sm"><div class="flex justify-between"><dt class="text-surface-500">Type</dt><dd class="font-semibold">Injection</dd></div><div class="flex justify-between"><dt class="text-surface-500">Material</dt><dd class="font-semibold">Steel H13</dd></div><div class="flex justify-between"><dt class="text-surface-500">Total Cycles</dt><dd class="font-semibold">125,000</dd></div><div class="flex justify-between"><dt class="text-surface-500">Life Expectancy</dt><dd class="font-semibold">500,000</dd></div></dl></x-card></div>
    </div>

@endsection
