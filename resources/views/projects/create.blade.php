@extends('components.layouts.app')

@section('content')
    @section('title', 'New Project')

    <div class="flex items-center gap-2 text-sm mb-6">
        <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
        <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
        <span class="text-surface-700 font-medium">New Project</span>
    </div>

    <div class="max-w-3xl">
        <h1 class="text-2xl font-bold text-surface-900 mb-2">Create New Project</h1>
        <p class="text-sm text-surface-500 mb-8">Fill in the details to create a new manufacturing project</p>

        <x-card>
            <form class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-form-input label="Project Name" name="name" placeholder="Enter project name" required icon="briefcase" />
                    <x-form-input label="Client" name="client" placeholder="Enter client name" required icon="user" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-form-input label="Project Manager" name="manager" placeholder="Select project manager" required icon="user-check" />
                    <x-form-input label="Budget" name="budget" placeholder="$0.00" required icon="shopping-cart" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-form-input label="Start Date" name="start_date" type="date" required icon="calendar" />
                    <x-form-input label="Deadline" name="deadline" type="date" required icon="calendar" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-form-input label="Priority" name="priority" type="select" required icon="flag">
                        <option value="">Select priority</option>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </x-form-input>
                    <x-form-input label="Department" name="department" type="select" required icon="users">
                        <option value="">Select department</option>
                        <option value="engineering">Engineering</option>
                        <option value="manufacturing">Manufacturing</option>
                        <option value="quality">Quality Control</option>
                        <option value="rd">R&D</option>
                    </x-form-input>
                </div>

                <x-form-input label="Description" name="description" type="textarea" placeholder="Enter project description and requirements..." helper="Provide a detailed description of the project scope and objectives." />

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-surface-100">
                    <x-button variant="outline" href="{{ route('projects.index') }}">Cancel</x-button>
                    <x-button variant="primary" type="submit" icon="plus">Create Project</x-button>
                </div>
            </form>
        </x-card>
    </div>

@endsection
