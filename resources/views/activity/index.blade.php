@extends('components.layouts.app')

@section('content')
    @section('title', 'Activity')<h1 class="text-2xl font-bold text-surface-900 mb-6">Activity Log</h1>
    <x-card padding="p-0"><x-data-table :headers="['time'=>'Time','user'=>'User','action'=>'Action','module'=>'Module','details'=>'Details']" :rows="[['time'=>'2 min ago','user'=>'John Doe','action'=>'Updated project','module'=>'Projects','details'=>'Alpha Manufacturing Line - status changed'],['time'=>'15 min ago','user'=>'Sarah Johnson','action'=>'Added machine','module'=>'Machines','details'=>'CNC Machine #15 registered'],['time':'1 hour ago','user'=>'Mike Chen','action'=>'Completed QC','module'=>'Quality','details'=>'Batch B-2401 passed inspection'],['time':'3 hours ago','user'=>'Anna Lee','action'=>'Uploaded file','module'=>'Projects','details'=>'design_v3.pdf uploaded to Alpha project']]"/></x-card>

@endsection
