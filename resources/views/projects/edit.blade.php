@extends('components.layouts.app')

@section('content')
    @section('title', 'Edit Project')
    <div class="flex items-center gap-2 text-sm mb-6"><a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500">Projects</a><x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300"/><span class="text-surface-700 font-medium">Edit</span></div>
    <div class="max-w-3xl"><h1 class="text-2xl font-bold text-surface-900 mb-2">Edit Project</h1><p class="text-sm text-surface-500 mb-8">Update project details and settings</p>
    <x-card>
        <form class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <x-form-input label="Project Name" name="name" value="Alpha Manufacturing Line" required icon="briefcase"/>
                <x-form-input label="Client" name="client" value="TechCorp Ltd" required icon="user"/>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <x-form-input label="Budget" name="budget" value="$125,000" required icon="shopping-cart"/>
                <x-form-input label="Deadline" name="deadline" type="date" value="2026-06-15" required icon="calendar"/>
            </div>
            <x-form-input label="Description" name="description" type="textarea" value="Design and implementation of an advanced manufacturing line."/>
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-surface-100">
                <x-button variant="outline" href="{{ route('projects.show', 1) }}">Cancel</x-button>
                <x-button variant="primary" type="submit" icon="edit">Update Project</x-button>
            </div>
        </form>
    </x-card></div>

@endsection
