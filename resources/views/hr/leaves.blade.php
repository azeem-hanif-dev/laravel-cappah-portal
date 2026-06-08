@extends('components.layouts.app')

@section('content')
    @section('title', 'Leaves')<div class="flex items-center justify-between mb-6"><h1 class="text-2xl font-bold text-surface-900">Leave Management</h1><x-button variant="primary" size="sm" icon="plus">Request Leave</x-button></div>
    <x-alert type="info" class="mb-6">2 pending leave requests awaiting your approval.</x-alert>
    <x-card padding="p-0"><x-data-table :headers="['employee'=>'Employee','type'=>'Type','from'=>'From','to'=>'To','days'=>'Days','status'=>'Status']" :rows="[['employee'=>'David Kim','type'=>'Sick','from'=>'Jun 05','to'=>'Jun 07','days'=>'3','status'=>'Approved'],['employee'=>'Anna Lee','type'=>'Vacation','from'=>'Jun 12','to'=>'Jun 16','days'=>'5','status'=>'Pending'],['employee'=>'Tom Wilson','type'=>'Personal','from'=>'Jun 03','to'=>'Jun 03','days'=>'1','status'=>'Approved'],['employee'=>'Lisa Brown','type'=>'Maternity','from'=>'Jul 01','to'=>'Sep 30','days'=>'92','status'=>'Pending']]"/></x-card>

@endsection
