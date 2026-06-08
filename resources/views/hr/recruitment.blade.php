@extends('components.layouts.app')

@section('content')
    @section('title', 'Recruitment')<div class="flex items-center justify-between mb-6"><h1 class="text-2xl font-bold text-surface-900">Recruitment</h1><x-button variant="primary" size="sm" icon="plus">Post Job</x-button></div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        <x-stat-card title="Open Positions" value="8" icon="briefcase" color="primary"/>
        <x-stat-card title="Applications" value="124" icon="file-text" color="info"/>
        <x-stat-card title="Interviews" value="15" icon="calendar" color="warning"/>
    </div>
    <x-card padding="p-0"><x-data-table :headers="['position'=>'Position','dept'=>'Department','applicants'=>'Applicants','posted'=>'Posted','deadline'=>'Deadline','status'=>'Status']" :rows="[['position'=>'Sr. Mechanical Engineer','dept'=>'Engineering','applicants'=>'32','posted'=>'May 20','deadline'=>'Jun 20','status'=>'Open'],['position'=>'Production Supervisor','dept'=>'Manufacturing','applicants':'18','posted'=>'May 15','deadline'=>'Jun 15','status'=>'Open'],['position'=>'QC Inspector','dept'=>'Quality','applicants':'45','posted'=>'May 10','deadline'=>'Jun 10','status'=>'Interviewing'],['position'=>'Data Analyst','dept'=>'Admin','applicants':'29','posted'=>'May 01','deadline'=>'Jun 01','status'=>'Closed']]"/></x-card>

@endsection
