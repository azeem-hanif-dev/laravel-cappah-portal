@extends('components.layouts.app')

@section('title', 'Suggestions')

@section('content')
@php
    $suggestions = $suggestions ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('settings.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Settings</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Suggestions</span>
</div>

<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Suggestions & Feedback</h1>
        <p class="text-sm text-surface-500 mt-1">Submit and review suggestions for system improvement</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div>
        <x-card>
            <x-slot name="header">Submit Suggestion</x-slot>
            <form method="POST" action="{{ route('admin.suggestions.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-form-input label="Title" name="title" placeholder="Enter suggestion title" required />
                <x-form-input label="Description" name="description" type="textarea" placeholder="Describe your suggestion in detail..." required />
                <x-form-input label="Attachment" name="file" type="file" helper="Attach a file (optional, max 5MB)" />
                <div class="flex justify-end">
                    <x-button variant="primary" size="sm" type="submit" icon="message-square">Submit Suggestion</x-button>
                </div>
            </form>
        </x-card>
    </div>

    <div class="lg:col-span-2">
        @if(!empty($suggestions))
            <div class="space-y-4">
                @foreach($suggestions as $suggestion)
                    <x-card padding="p-5">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-info-400 to-info-600 flex items-center justify-center shrink-0 shadow-md">
                                <span class="text-sm font-bold text-white">{{ strtoupper(substr($suggestion['title'] ?? $suggestion['created_by'] ?? '?', 0, 2)) }}</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="text-sm font-semibold text-surface-800">{{ $suggestion['title'] ?? 'Untitled' }}</span>
                                    <span class="text-xs text-surface-400">&middot;</span>
                                    <span class="text-xs text-surface-400">{{ $suggestion['created_at'] ?? $suggestion['date'] ?? 'N/A' }}</span>
                                    @if(!empty($suggestion['status']))
                                        @php
                                            $suggVariant = match(strtolower($suggestion['status'])) {
                                                'approved', 'implemented' => 'success',
                                                'rejected' => 'danger',
                                                'under review' => 'warning',
                                                default => 'default'
                                            };
                                        @endphp
                                        <x-badge variant="{{ $suggVariant }}" size="xs">{{ $suggestion['status'] }}</x-badge>
                                    @endif
                                </div>
                                <p class="text-sm text-surface-600 leading-relaxed">{{ $suggestion['description'] ?? '' }}</p>
                                <div class="flex items-center gap-2 mt-2">
                                    <span class="text-xs text-surface-400">By: {{ $suggestion['created_by'] ?? $suggestion['user_name'] ?? 'Unknown' }}</span>
                                    @if(!empty($suggestion['file']))
                                        <a href="{{ $suggestion['file'] }}" class="text-xs text-primary-500 hover:text-primary-600 font-medium">Download Attachment</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @else
            <x-empty-state icon="message-square" title="No suggestions yet" description="Suggestions submitted by users will appear here. Be the first to submit!" />
        @endif
    </div>
</div>

@endsection
