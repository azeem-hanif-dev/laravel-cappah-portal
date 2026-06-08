@extends('components.layouts.app')

@section('title', 'User Management')

@section('content')
@php
    $users = $users ?? [];
    $departments = $departments ?? [];
    $employees = $employees ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('settings.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Settings</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Users</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">User Management</h1>
        <p class="text-sm text-surface-500 mt-1">Manage portal users, roles, and permissions</p>
    </div>
    <x-button variant="primary" size="sm" icon="user-plus" @click="$refs.addUserModal.open = true">Add User</x-button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-6">
    <x-stat-card title="Total Users" :value="count($users)" icon="users" color="primary" />
    <x-stat-card title="Active Users" :value="collect($users)->where('status', 'Active')->count()" icon="user-check" color="success" />
    <x-stat-card title="Admins" :value="collect($users)->where('type', 'Admin')->count()" icon="shield" color="indigo" />
</div>

<x-card padding="p-0" class="overflow-hidden">
    <x-data-table
        :headers="[
            'full_name' => 'Full Name',
            'username' => 'Username',
            'email' => 'Email',
            'phone' => 'Phone',
            'type' => 'Type',
            'department' => 'Department',
            'status' => 'Status',
        ]"
        :rows="collect($users)->map(function($u) {
            return [
                'full_name' => $u['full_name'] ?? $u['name'] ?? 'N/A',
                'username' => $u['username'] ?? 'N/A',
                'email' => $u['email'] ?? 'N/A',
                'phone' => $u['phone'] ?? $u['mobile'] ?? 'N/A',
                'type' => $u['type'] ?? $u['user_type'] ?? 'User',
                'department' => $u['department_name'] ?? $u['department'] ?? 'N/A',
                'status' => $u['status'] ?? 'Active',
            ];
        })->toArray()"
    />
</x-card>

<x-modal id="addUserModal" title="Add New User" size="lg" x-ref="addUserModal">
    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-form-input label="Full Name" name="full_name" placeholder="Enter full name" required />
            <x-form-input label="Username" name="username" placeholder="Enter username" required />
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-form-input label="Email" name="email" type="email" placeholder="Enter email" required />
            <x-form-input label="Phone" name="phone" placeholder="Enter phone number" />
        </div>
        <x-form-input label="Password" name="password" type="password" placeholder="Enter password" required />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-form-input label="User Type" name="type" type="select" required>
                <option value="">Select Type</option>
                <option value="Admin">Admin</option>
                <option value="Manager">Manager</option>
                <option value="Supervisor">Supervisor</option>
                <option value="User">User</option>
                <option value="Viewer">Viewer</option>
            </x-form-input>
            <x-form-input label="Department" name="department_id" type="select">
                <option value="">Select Department</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept['id'] ?? $dept['department_id'] ?? '' }}">{{ $dept['name'] ?? $dept['department_name'] ?? '' }}</option>
                @endforeach
            </x-form-input>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-form-input label="Employee" name="employee_id" type="select">
                <option value="">Link to Employee (optional)</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp['employee_id'] ?? $emp['id'] ?? '' }}">{{ $emp['full_name'] ?? $emp['name'] ?? '' }}</option>
                @endforeach
            </x-form-input>
            <div class="flex items-center">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_erp_user" value="1" class="w-4 h-4 rounded-md border-surface-300 text-primary-600 focus:ring-primary-500/20" />
                    <span class="text-sm font-medium text-surface-700">ERP User</span>
                </label>
            </div>
        </div>
        <div class="flex justify-end gap-3 pt-2">
            <x-button variant="outline" size="sm" type="button" @click="$refs.addUserModal.open = false">Cancel</x-button>
            <x-button variant="primary" size="sm" type="submit" icon="user-plus">Add User</x-button>
        </div>
    </form>
</x-modal>

@endsection
