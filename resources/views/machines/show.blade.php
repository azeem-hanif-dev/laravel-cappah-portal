@extends('components.layouts.app')

@section('content')
    @section('title', 'Machine Details')
    <div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('machines.index') }}" class="text-surface-400 hover:text-primary-500">Machines</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">CNC Machine #14</span></div>
    <div class="flex items-center justify-between mb-6"><div class="flex items-center gap-3"><div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center shadow-lg shadow-primary-500/20"><x-icons.icon name="cpu" class="w-6 h-6 text-white"/></div><div><h1 class="text-2xl font-bold text-surface-900">CNC Machine #14</h1><x-badge variant="success" dot>Running</x-badge></div></div><x-button variant="primary" size="sm" icon="edit">Edit</x-button></div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <x-card><x-slot name="header">Performance Metrics</x-slot><div x-data x-init="new ApexCharts($el,{series:[{name:'Efficiency',data:[95,93,96,94,97,95,94]},{name:'Target',data:[90,90,90,90,90,90,90]}],chart:{type:'line',height:280,fontFamily:'Inter,system-ui,sans-serif',foreColor:'#94a3b8'},colors:['#6366f1','#e2e8f0'],stroke:{curve:'smooth',width:3},grid:{borderColor:'#f1f5f9',strokeDashArray:4},xaxis:{categories:['Mon','Tue','Wed','Thu','Fri','Sat','Sun']}}).render()" class="h-[280px]"></div></x-card>
            <x-card><x-slot name="header">Maintenance History</x-slot><div class="space-y-3">
                @foreach([['date'=>'May 20, 2026','type'=>'Routine','tech'=>'Mike Chen','notes'=>'Oil change and calibration'],['date'=>'Apr 15, 2026','type'=>'Repair','tech'=>'Tom Wilson','notes'=>'Replaced spindle bearing'],['date'=>'Mar 01, 2026','type'=>'Inspection','tech'=>'Lisa Brown','notes'=>'Annual safety inspection passed']] as $m)
                <div class="flex items-start gap-3 py-3 border-b border-surface-100 last:border-0"><div class="w-8 h-8 rounded-lg bg-surface-100 flex items-center justify-center shrink-0"><x-icons.icon name="tool" class="w-4 h-4 text-surface-500"/></div><div class="flex-1"><p class="text-sm font-medium text-surface-700">{{$m['type']}} - {{$m['date']}}</p><p class="text-xs text-surface-500">{{$m['tech']}} &middot; {{$m['notes']}}</p></div></div>
                @endforeach
            </div></x-card>
        </div>
        <div class="space-y-6">
            <x-card><x-slot name="header">Details</x-slot><dl class="space-y-3 text-sm"><div class="flex justify-between"><dt class="text-surface-500">Type</dt><dd class="font-semibold text-surface-800">CNC Mill</dd></div><div class="flex justify-between"><dt class="text-surface-500">Department</dt><dd class="font-semibold text-surface-800">Manufacturing</dd></div><div class="flex justify-between"><dt class="text-surface-500">Serial No.</dt><dd class="font-semibold text-surface-800">CNC-014-2024</dd></div><div class="flex justify-between"><dt class="text-surface-500">Install Date</dt><dd class="font-semibold text-surface-800">Jan 10, 2024</dd></div><div class="flex justify-between"><dt class="text-surface-500">Total Runtime</dt><dd class="font-semibold text-surface-800">4,820 hrs</dd></div></dl></x-card>
        </div>
    </div>

@endsection
