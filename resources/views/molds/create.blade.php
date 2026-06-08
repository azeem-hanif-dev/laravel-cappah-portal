@extends('components.layouts.app')

@section('content')
    @section('title', 'Add Mold')
    <div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('molds.index') }}" class="text-surface-400 hover:text-primary-500">Molds</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Add New</span></div>
    <div class="max-w-3xl"><h1 class="text-2xl font-bold text-surface-900 mb-2">Add New Mold</h1><p class="text-sm text-surface-500 mb-8">Register a new mold</p>
    <x-card><form class="space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5"><x-form-input label="Mold Name" name="name" required icon="box"/><x-form-input label="Mold Type" name="type" type="select" required><option value="">Select type</option><option>Injection</option><option>Die Cast</option><option>Blow</option><option>Compression</option></x-form-input></div>
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-surface-100"><x-button variant="outline" href="{{ route('molds.index') }}">Cancel</x-button><x-button variant="primary" type="submit" icon="plus">Add Mold</x-button></div>
    </form></x-card></div>

@endsection
