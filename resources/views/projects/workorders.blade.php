@extends('components.layouts.app')

@section('content')
    @section('title', 'Work Orders')
    <div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500">Projects</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Work Orders</span></div>
    <div class="flex items-center justify-between mb-6"><h1 class="text-2xl font-bold text-surface-900">Work Orders</h1><x-button variant="primary" size="sm" icon="plus">New Work Order</x-button></div>
    <x-card padding="p-0"><x-data-table :headers="['wo'=>'WO #','project'=>'Project','type'=>'Type','priority'=>'Priority','assigned'=>'Assigned To','status'=>'Status']" :rows="[['wo'=>'WO-0042','project'=>'Alpha Mfg','type'=>'Assembly','priority'=>'High','assigned'=>'Mike Chen','status'=>'In Progress'],['wo'=>'WO-0041','project'=>'Beta Opt','type'=>'Inspection','priority'=>'Medium','assigned'=>'Lisa Brown','status'=>'Completed'],['wo'=>'WO-0040','project'=>'Delta Scale','type'=>'Installation','priority'=>'Critical','assigned'=>'Tom Wilson','status'=>'Pending'],['wo'=>'WO-0039','project'=>'Gamma QC','type'=>'Testing','priority'=>'Low','assigned'=>'Anna Lee','status'=>'Completed']]"/></x-card>

@endsection
