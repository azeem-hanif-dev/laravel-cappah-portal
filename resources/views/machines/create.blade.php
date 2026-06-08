@extends('components.layouts.app')

@section('content')
    @section('title', 'Add Machine')
    <div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('machines.index') }}" class="text-surface-400 hover:text-primary-500">Machines</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Add New</span></div>
    <div class="max-w-3xl"><h1 class="text-2xl font-bold text-surface-900 mb-2">Add New Machine</h1><p class="text-sm text-surface-500 mb-8">Register a new machine in the system</p>
    <x-card>
        <form class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <x-form-input label="Machine Name" name="name" placeholder="Enter machine name" required icon="cpu"/>
                <x-form-input label="Machine Type" name="type" type="select" required><option value="">Select type</option><option>CNC Mill</option><option>Injection Molder</option><option>Laser Cutter</option><option>Robot Arm</option><option>Hydraulic Press</option></x-form-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <x-form-input label="Department" name="department" type="select" required><option value="">Select department</option><option>Manufacturing</option><option>Production</option><option>Assembly</option><option>Forming</option></x-form-input>
                <x-form-input label="Serial Number" name="serial" placeholder="SN-0000" required/>
            </div>
            <x-form-input label="Specifications" name="specs" type="textarea" placeholder="Machine specifications and details..."/>
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-surface-100">
                <x-button variant="outline" href="{{ route('machines.index') }}">Cancel</x-button>
                <x-button variant="primary" type="submit" icon="plus">Add Machine</x-button>
            </div>
        </form>
    </x-card></div>

@endsection
