@extends('components.layouts.app')

@section('content')
    @section('title', 'Mold Production')<div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('molds.index') }}" class="text-surface-400 hover:text-primary-500">Molds</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Production</span></div><h1 class="text-2xl font-bold text-surface-900 mb-6">Mold Production</h1>
    <x-card padding="p-0"><x-data-table :headers="['mold'=>'Mold','batch'=>'Batch #','product'=>'Product','qty'=>'Quantity','date'=>'Date','status'=>'Status']" :rows="[['mold'=>'IM #A12','batch'=>'B-2401','product'=>'Widget Pro','qty'=>'5,000','date'=>'Jun 02','status'=>'Completed'],['mold'=>'DC #B07','batch'=>'B-2402','product'=>'Housing V2','qty'=>'3,200','date'=>'Jun 01','status'=>'In Progress'],['mold'=>'BM #C03','batch'=>'B-2403','product'=>'Bottle 500ml','qty':'10,000','date'=>'May 30','status'=>'Completed']]"/></x-card>

@endsection
