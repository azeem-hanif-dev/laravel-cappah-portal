@extends('components.layouts.app')

@section('content')
    @section('title', 'Employees')<div class="flex items-center justify-between mb-6"><div><h1 class="text-2xl font-bold text-surface-900">Employees</h1><p class="text-sm text-surface-500 mt-1">Manage all employee records</p></div><x-button variant="primary" size="sm" icon="user-plus">Add Employee</x-button></div>
    <x-card padding="p-0"><x-data-table :headers="['name'=>'Name','dept'=>'Department','role'=>'Role','email'=>'Email','phone'=>'Phone','status'=>'Status']" :rows="[['name'=>'Sarah Johnson','dept'=>'Engineering','role'=>'Sr. Engineer','email'=>'sarah.j@cappah.com','phone'=>'+1-555-0101','status'=>'Active'],['name'=>'Mike Chen','dept'=>'Manufacturing','role'=>'Production Lead','email'=>'mike.c@cappah.com','phone'=>'+1-555-0102','status'=>'Active'],['name'=>'Anna Lee','dept'=>'Design','role'=>'UX Designer','email'=>'anna.l@cappah.com','phone'=>'+1-555-0103','status'=>'Active'],['name'=>'David Kim','dept'=>'R&D','role'=>'Research Lead','email'=>'david.k@cappah.com','phone'=>'+1-555-0104','status'=>'On Leave'],['name'=>'Lisa Brown','dept'=>'Quality','role'=>'QC Manager','email'=>'lisa.b@cappah.com','phone'=>'+1-555-0105','status'=>'Active']]"/></x-card>

@endsection
