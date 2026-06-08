@extends('components.layouts.app')

@section('content')
    @section('title', 'My Profile')<h1 class="text-2xl font-bold text-surface-900 mb-6">My Profile</h1>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div><x-card class="text-center"><div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center mx-auto mb-4 shadow-lg shadow-primary-500/25"><span class="text-2xl font-bold text-white">JD</span></div><h2 class="text-lg font-bold text-surface-900">John Doe</h2><p class="text-sm text-surface-500">Administrator</p><p class="text-xs text-surface-400 mt-1">john.doe@cappah.com</p><div class="mt-4 pt-4 border-t border-surface-100"><x-button variant="outline" size="sm" icon="edit" class="w-full justify-center">Edit Profile</x-button></div></x-card></div>
        <div class="lg:col-span-2"><x-card><x-slot name="header">Profile Information</x-slot><form class="space-y-4"><div class="grid grid-cols-1 sm:grid-cols-2 gap-4"><x-form-input label="First Name" name="first_name" value="John"/><x-form-input label="Last Name" name="last_name" value="Doe"/></div><x-form-input label="Email" name="email" type="email" value="john.doe@cappah.com"/><x-form-input label="Phone" name="phone" value="+1 (555) 123-4567"/><x-form-input label="Department" name="department" value="Administration"/><div class="flex justify-end"><x-button variant="primary" size="sm" icon="edit">Update Profile</x-button></div></form></x-card></div>
    </div>

@endsection
