@extends('components.layouts.app')

@section('title', 'Project Comments')

@section('content')
@php
    $project = $project ?? null;
    $comments = $comments ?? [];
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('projects.show', $project['project_id'] ?? 0) }}" class="text-surface-400 hover:text-primary-500 transition-colors">{{ $project['sub_acc_id'] ?? 'Project' }}</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">Comments</span>
</div>

<div class="flex items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900">Comments</h1>
        <p class="text-sm text-surface-500 mt-1">{{ count($comments) }} comments on {{ $project['sub_acc_id'] ?? 'this project' }}</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-5">
        @forelse($comments as $comment)
            <x-card padding="p-5">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center shrink-0 shadow-md">
                        <span class="text-sm font-bold text-white">{{ strtoupper(substr($comment['author'] ?? $comment['user_name'] ?? $comment['created_by'] ?? '?', 0, 2)) }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-sm font-semibold text-surface-800">{{ $comment['author'] ?? $comment['user_name'] ?? $comment['created_by'] ?? 'Unknown' }}</span>
                            <span class="text-xs text-surface-400">&middot;</span>
                            <span class="text-xs text-surface-400">{{ $comment['created_at'] ?? $comment['comment_date'] ?? 'N/A' }}</span>
                        </div>
                        <p class="text-sm text-surface-600 leading-relaxed">{{ $comment['text'] ?? $comment['comment_text'] ?? $comment['body'] ?? '' }}</p>
                    </div>
                </div>
            </x-card>
        @empty
            <x-empty-state icon="message-square" title="No comments yet" description="Be the first to add a comment on this project." />
        @endforelse
    </div>

    <div>
        <x-card>
            <x-slot name="header">Add Comment</x-slot>
            <form method="POST" action="{{ route('projects.comments.add', $project['project_id'] ?? 0) }}" class="space-y-4">
                @csrf
                <x-form-input label="Your Comment" name="comment_text" type="textarea" placeholder="Type your comment here..." required />
                <div class="flex justify-end">
                    <x-button variant="primary" size="sm" type="submit" icon="message-square">Post Comment</x-button>
                </div>
            </form>
        </x-card>
    </div>
</div>

@endsection
