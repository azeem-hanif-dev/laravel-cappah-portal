@extends('components.layouts.app')

@section('content')
    @section('title', 'Machine Maintenance')
    <div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('machines.index') }}" class="text-surface-400 hover:text-primary-500">Machines</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Maintenance</span></div>
    <div class="flex items-center justify-between mb-6"><h1 class="text-2xl font-bold text-surface-900">Machine Maintenance</h1><x-button variant="primary" size="sm" icon="plus">Schedule Maintenance</x-button></div>
    <x-card padding="p-0"><x-data-table :headers="['machine'=>'Machine','type'=>'Type','date'=>'Date','tech'=>'Technician','status'=>'Status','notes'=>'Notes']" :rows="[['machine'=>'CNC Machine #14','type'=>'Routine','date'=>'Jun 10, 2026','tech'=>'Mike Chen','status'=>'Scheduled','notes'=>'Oil change & calibration'],['machine'=>'Laser Cutter #03','type'=>'Repair','date'=>'Jun 01, 2026','tech'=>'Tom Wilson','status'=>'In Progress','notes'=>'Lens replacement'],['machine'=>'Assembly Robot #21','type'=>'Inspection','date'=>'May 28, 2026','tech'=>'Lisa Brown','status'=>'Completed','notes'=>'All checks passed'],['machine'=>'Hydraulic Press #05','type'=>'Overhaul','date'=>'May 15, 2026','tech'=>'Mike Chen','status'=>'Completed','notes'=>'Full system overhaul']]"/></x-card>

@endsection
