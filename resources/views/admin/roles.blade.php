@extends('components.layouts.app')

@section('title', 'User Roles')

@section('content')
@php
    $user = $user ?? null;
    $portalRoutes = $portalRoutes ?? [];
    $userPermissions = $userPermissions ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('settings.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Settings</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('admin.users') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Users</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Roles</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">User Roles & Permissions</h1>
        <p class="text-sm text-surface-500 mt-1">
            Configure access for <span class="font-semibold text-surface-700">{{ $user['full_name'] ?? $user['username'] ?? 'User' }}</span>
        </p>
    </div>
</div>

<x-card>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center">
                <span class="text-sm font-bold text-white">{{ strtoupper(substr($user['full_name'] ?? $user['username'] ?? '?', 0, 2)) }}</span>
            </div>
            <div>
                <p class="text-sm font-semibold text-surface-800">{{ $user['full_name'] ?? $user['username'] ?? 'N/A' }}</p>
                <p class="text-xs text-surface-400">Type: {{ $user['type'] ?? 'User' }}</p>
            </div>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('admin.roles.update', $user['id'] ?? 0) }}" x-data="{ permissions: @js($userPermissions) }">
        @csrf
        @method('PUT')

        <div class="flex items-center justify-between mb-4 pb-4 border-b border-surface-100">
            <p class="text-sm text-surface-500">Toggle ALLOW/BLOCK for each route. Toggled on means <span class="font-semibold text-success-600">ALLOW</span>.</p>
            <div class="flex items-center gap-3">
                <x-button variant="ghost" size="xs" type="button" @click="Object.keys(permissions).forEach(function(k) { permissions[k] = true; })" icon="check-circle">Allow All</x-button>
                <x-button variant="ghost" size="xs" type="button" @click="Object.keys(permissions).forEach(function(k) { permissions[k] = false; })" icon="x-circle">Block All</x-button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse($portalRoutes as $route)
                <div class="flex items-center justify-between p-3 bg-surface-50 rounded-xl hover:bg-surface-100 transition-colors">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <x-icons.icon name="{{ $route['icon'] ?? 'chevron-right' }}" class="w-4 h-4 text-surface-400 shrink-0" />
                        <span class="text-sm font-medium text-surface-700 truncate">{{ $route['label'] ?? $route['name'] ?? $route['route'] }}</span>
                    </div>
                    <button type="button"
                        @@click="permissions['{{ $route['route'] ?? $route['name'] }}'] = !permissions['{{ $route['route'] ?? $route['name'] }}']"
                        class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-200 focus:outline-none"
                        :class="permissions['{{ $route['route'] ?? $route['name'] }}'] ? 'bg-success-500' : 'bg-surface-300'">
                        <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition-transform duration-200"
                            :class="permissions['{{ $route['route'] ?? $route['name'] }}'] ? 'translate-x-5' : 'translate-x-0.5'"></span>
                    </button>
                </div>
            @empty
                <div class="col-span-full">
                    <x-empty-state icon="shield" title="No routes configured" description="No portal routes have been registered for role assignment." />
                </div>
            @endforelse
        </div>

        <div class="flex justify-end mt-6 pt-4 border-t border-surface-100">
            <x-button variant="primary" size="sm" type="submit" icon="shield">Save Permissions</x-button>
        </div>
    </form>
</x-card>

@endsection
