@extends('components.layouts.app')

@section('content')
    @section('title', 'Quality Parameters')<div class="flex items-center justify-between mb-6"><h1 class="text-2xl font-bold text-surface-900">Quality Parameters</h1><x-button variant="primary" size="sm" icon="plus">Add Parameter</x-button></div>
    <x-card padding="p-0"><x-data-table :headers="['name'=>'Parameter','category'=>'Category','unit'=>'Unit','min'=>'Min','max'=>'Max','required'=>'Required']" :rows="[['name'=>'Tensile Strength','category'=>'Mechanical','unit'=>'MPa','min'=>'200','max'=>'400','required'=>'Yes'],['name'=>'Weight','category'=>'Physical','unit'=>'g','min'=>'45','max'=>'55','required'=>'Yes'],['name'=>'Color','category'=>'Visual','unit'=>'HEX','min'=>'-','max'=>'-','required'=>'Yes'],['name'=>'Surface Finish','category'=>'Visual','unit'=>'Ra','min'=>'0.2','max'=>'0.8','required'=>'No']]"/></x-card>

@endsection
