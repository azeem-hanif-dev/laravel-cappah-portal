@props(['errors' => null])

@php $errors = $errors ?? $errors ?? null; @endphp

@if($errors && $errors->any())
    <div x-data="{ show: true }" x-show="show" x-transition class="mb-6">
        <x-alert type="danger" :dismissible="true">
            <x-slot name="title">Please fix the following errors</x-slot>
            <ul class="list-disc list-inside space-y-0.5 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    </div>
@endif

@if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-transition class="mb-6">
        <x-alert type="success" :dismissible="true">
            {{ session('success') }}
        </x-alert>
    </div>
@endif

@if(session('error'))
    <div x-data="{ show: true }" x-show="show" x-transition class="mb-6">
        <x-alert type="danger" :dismissible="true">
            {{ session('error') }}
        </x-alert>
    </div>
@endif

@if(session('warning'))
    <div x-data="{ show: true }" x-show="show" x-transition class="mb-6">
        <x-alert type="warning" :dismissible="true">
            {{ session('warning') }}
        </x-alert>
    </div>
@endif

@if(session('info'))
    <div x-data="{ show: true }" x-show="show" x-transition class="mb-6">
        <x-alert type="info" :dismissible="true">
            {{ session('info') }}
        </x-alert>
    </div>
@endif
