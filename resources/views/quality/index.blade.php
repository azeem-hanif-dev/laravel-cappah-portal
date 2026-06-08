@extends('components.layouts.app')

@section('content')
    @section('title', 'Quality Control')<h1 class="text-2xl font-bold text-surface-900 mb-6">Quality Control Dashboard</h1>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <x-stat-card title="Quality Score" value="96.8%" icon="shield" color="success" trend="2.1"/>
        <x-stat-card title="Pass Rate" value="98.2%" icon="check-circle" color="primary" trend="1.5"/>
        <x-stat-card title="Defects" value="42" icon="alert-circle" color="warning" trend="-8"/>
        <x-stat-card title="Inspections" value="1,280" icon="eye" color="info" trend="12"/>
    </div>
    <x-card padding="p-0"><x-data-table :headers="['batch'=>'Batch #','product'=>'Product','inspector'=>'Inspector','result'=>'Result','score'=>'Score','date'=>'Date']" :rows="[['batch'=>'B-2401','product'=>'Widget Pro','inspector'=>'Lisa Brown','result'=>'Passed','score'=>'98%','date'=>'Jun 03'],['batch'=>'B-2402','product'=>'Housing V2','inspector'=>'Tom Wilson','result'=>'Passed','score'=>'95%','date'=>'Jun 02'],['batch'=>'B-2403','product'=>'Bottle 500ml','inspector'=>'Lisa Brown','result'=>'Passed','score'=>'99%','date'=>'Jun 01'],['batch'=>'B-2399','product'=>'Seal Ring','inspector'=>'Tom Wilson','result'=>'Failed','score'=>'72%','date'=>'May 30']]"/></x-card>

@endsection
