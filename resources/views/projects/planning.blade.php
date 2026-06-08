@extends('components.layouts.app')

@section('content')
    @section('title', 'Project Planning')
    <div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500">Projects</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Planning</span></div>
    <div class="flex items-center justify-between mb-6"><h1 class="text-2xl font-bold text-surface-900">Project Planning</h1><x-button variant="primary" size="sm" icon="plus">Add Milestone</x-button></div>
    <x-card padding="p-0"><x-data-table :headers="['milestone'=>'Milestone','project'=>'Project','start'=>'Start','end'=>'End','status'=>'Status','progress'=>'Progress']" :rows="[['milestone'=>'Design Phase','project'=>'Alpha Manufacturing','start'=>'Jan 15','end'=>'Feb 28','status'=>'Completed','progress'=>'100%'],['milestone'=>'Development','project'=>'Alpha Manufacturing','start'=>'Mar 01','end'=>'May 15','status'=>'In Progress','progress'=>'75%'],['milestone'=>'Testing','project'=>'Alpha Manufacturing','start'=>'May 16','end'=>'Jun 10','status'=>'Pending','progress'=>'0%'],['milestone'=>'Delivery','project'=>'Alpha Manufacturing','start'=>'Jun 11','end'=>'Jun 15','status'=>'Pending','progress'=>'0%']]"/></x-card>

@endsection
