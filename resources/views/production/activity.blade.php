@extends('components.layouts.app')

@section('content')
    @section('title', 'Production Activity')<h1 class="text-2xl font-bold text-surface-900 mb-6">Production Activity Log</h1>
    <x-card padding="p-0"><x-data-table :headers="['timestamp'=>'Timestamp','line'=>'Line','action'=>'Action','operator'=>'Operator','status'=>'Status']" :rows="[['timestamp'=>'Jun 03, 09:15 AM','line'=>'Line A','action'=>'Shift started','operator'=>'Mike Chen','status'=>'Complete'],['timestamp'=>'Jun 03, 09:30 AM','line'=>'Line B','action'=>'Material loaded','operator'=>'Anna Lee','status'=>'Complete'],['timestamp'=>'Jun 03, 10:45 AM','line'=>'Line A','action'=>'QC check','operator'=>'Tom Wilson','status'=>'Passed'],['timestamp'=>'Jun 03, 11:20 AM','line'=>'Line C','action'=>'Downtime reported','operator'=>'Lisa Brown','status'=>'Resolved']]"/></x-card>

@endsection
