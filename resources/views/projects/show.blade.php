@extends('components.layouts.app')

@section('title', $project['sub_acc_id'] ?? 'Project Overview')

@section('content')
@php
    $status = $project['status'] ?? 'CREATED';
    $statusColors = ['CREATED' => 'warning', 'INPROCESS' => 'primary', 'COMPLETED' => 'success', 'CANCELED' => 'danger', 'HOLD' => 'warning'];
    $statusColor = $statusColors[$status] ?? 'primary';
@endphp

<!-- Breadcrumb -->
<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500">Projects</a>
    <svg class="w-3 h-3 text-surface-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m9 18 6-6-6-6"/></svg>
    <span class="text-surface-700 font-medium truncate">{{ $project['sub_acc_id'] ?? 'Project #'.$id }}</span>
</div>

<!-- Header -->
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-surface-900 flex items-center gap-3">
            {{ $project['sub_acc_id'] ?? 'Project' }}
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-{{ $statusColor }}-50 text-{{ $statusColor }}-700 border border-{{ $statusColor }}-200">
                {{ $status }}
            </span>
        </h1>
        <p class="text-sm text-surface-500 mt-1">
            {{ $project['client_name'] ?? '' }} |
            Department: {{ $project['depart_id'] ?? 'N/A' }}
        </p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('projects.edit', $id) }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-surface-100 hover:bg-surface-200 text-surface-700 rounded-lg text-sm font-medium">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Edit
        </a>
        <a href="{{ route('projects.status-manage', $id) }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm font-semibold">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
            Change Status
        </a>
    </div>
</div>

<!-- Project Info Card -->
<x-card class="mb-6">
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
        <div><span class="text-surface-400">Start Date</span><p class="font-semibold text-surface-800">{{ substr($project['start_date'] ?? 'N/A', 0, 10) }}</p></div>
        <div><span class="text-surface-400">Due Date</span><p class="font-semibold text-surface-800">{{ substr($project['due_date'] ?? 'N/A', 0, 10) }}</p></div>
        <div><span class="text-surface-400">Target Hours</span><p class="font-semibold text-surface-800">{{ $project['target_hours'] ?? 0 }}</p></div>
        <div><span class="text-surface-400">Status</span><p class="font-semibold text-{{ $statusColor }}-600">{{ $status }}</p></div>
    </div>
    @if(!empty($project['remarks']))
    <div class="mt-4 pt-4 border-t border-surface-100">
        <span class="text-surface-400 text-sm">Remarks</span>
        <p class="text-surface-700 mt-1">{{ $project['remarks'] }}</p>
    </div>
    @endif
</x-card>

<!-- Sub-Navigation Tabs -->
<div class="flex flex-wrap gap-1 mb-6 border-b border-surface-200 pb-0">
    @php
    $tabs = [
        '' => ['label' => 'Overview', 'route' => 'projects.show', 'active' => request()->routeIs('projects.show')],
        'sub-items' => ['label' => 'Sub Items', 'route' => 'projects.sub-items', 'count' => $subItemCount ?? 0],
        'comments' => ['label' => 'Comments', 'route' => 'projects.comments', 'count' => count($comments ?? [])],
        'calculations' => ['label' => 'Calculations', 'route' => 'projects.calculations', 'count' => count($calculations ?? [])],
        'material' => ['label' => 'Material', 'route' => 'projects.material'],
        'purchase' => ['label' => 'Purchase', 'route' => 'projects.purchase'],
    ];
    @endphp
    @foreach($tabs as $key => $tab)
        <a href="{{ route($tab['route'], ['id' => $id] + ($key ? [$key => $id] : [])) }}"
           class="px-4 py-2.5 text-sm font-medium rounded-t-lg transition-colors
                  {{ isset($tab['active']) && $tab['active'] ? 'text-primary-600 border-b-2 border-primary-600 bg-primary-50/50' : 'text-surface-500 hover:text-surface-700 hover:bg-surface-50' }}">
            {{ $tab['label'] }}
            @if(isset($tab['count']))
                <span class="ml-1.5 text-xs bg-surface-200 text-surface-600 px-1.5 py-0.5 rounded-full">{{ $tab['count'] }}</span>
            @endif
        </a>
    @endforeach
</div>

<!-- Quick Stats -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl p-4 border border-surface-200 shadow-sm">
        <p class="text-xs text-surface-400 font-medium">Target Hours</p>
        <p class="text-xl font-bold text-surface-800 mt-1">{{ $project['target_hours'] ?? 0 }}</p>
    </div>
    <div class="bg-white rounded-xl p-4 border border-surface-200 shadow-sm">
        <p class="text-xs text-surface-400 font-medium">Status</p>
        <p class="text-xl font-bold text-{{ $statusColor }}-600 mt-1">{{ $status }}</p>
    </div>
    <div class="bg-white rounded-xl p-4 border border-surface-200 shadow-sm">
        <p class="text-xs text-surface-400 font-medium">Comments</p>
        <p class="text-xl font-bold text-surface-800 mt-1">{{ count($comments ?? []) }}</p>
    </div>
    <div class="bg-white rounded-xl p-4 border border-surface-200 shadow-sm">
        <p class="text-xs text-surface-400 font-medium">Sub-Projects</p>
        <p class="text-xl font-bold text-surface-800 mt-1">{{ count($subProjects ?? []) }}</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Comments Section -->
    <div class="lg:col-span-2">
        <x-card>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-surface-800">Comments</h2>
                <span class="text-sm text-surface-400">{{ count($comments ?? []) }} total</span>
            </div>
            @if(empty($comments))
                <div class="text-center py-8 text-surface-400">
                    <p>No comments yet.</p>
                </div>
            @else
                <div class="space-y-4 max-h-96 overflow-y-auto">
                    @foreach(array_slice($comments, 0, 10) as $comment)
                    <div class="flex gap-3 pb-4 border-b border-surface-100 last:border-0 last:pb-0">
                        <div class="w-8 h-8 rounded-full bg-primary-100 flex items-center justify-center shrink-0">
                            <span class="text-xs font-bold text-primary-600">{{ strtoupper(substr($comment['user_name'] ?? 'U', 0, 2)) }}</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-sm font-semibold text-surface-700">{{ $comment['user_name'] ?? 'Unknown' }}</span>
                                <span class="text-xs text-surface-400">{{ substr($comment['creation_date'] ?? '', 0, 10) }}</span>
                            </div>
                            <p class="text-sm text-surface-600">{{ $comment['comment_text'] ?? '' }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
            <form action="{{ route('projects.comments.add', $id) }}" method="POST" class="mt-4 pt-4 border-t border-surface-100">
                @csrf
                <textarea name="comment_text" rows="2" placeholder="Add a comment..." class="w-full px-3 py-2 border border-surface-200 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 focus:border-primary-500 resize-none" required></textarea>
                <button type="submit" class="mt-2 inline-flex items-center gap-1.5 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm font-medium">
                    Post Comment
                </button>
            </form>
        </x-card>
    </div>

    <!-- Sidebar: Sub-Projects & Activity -->
    <div class="space-y-6">
        @if(!empty($subProjects))
        <x-card>
            <h3 class="text-sm font-bold text-surface-700 mb-3">Sub-Projects</h3>
            <div class="space-y-2">
                @foreach(array_slice($subProjects, 0, 5) as $sub)
                <a href="{{ route('projects.show', $sub['project_id']) }}" class="flex items-center justify-between p-2 rounded-lg hover:bg-surface-50 transition-colors">
                    <span class="text-sm text-surface-600 truncate">{{ $sub['sub_acc_id'] ?? 'Sub #'.$sub['project_id'] }}</span>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-surface-100 text-surface-500">{{ $sub['status'] ?? 'CREATED' }}</span>
                </a>
                @endforeach
            </div>
        </x-card>
        @endif

        <!-- Calculations Summary -->
        @if(!empty($calculations))
        <x-card>
            <h3 class="text-sm font-bold text-surface-700 mb-3">Calculations</h3>
            <div class="space-y-2">
                @foreach(array_slice($calculations, 0, 5) as $calc)
                <div class="flex justify-between text-sm">
                    <span class="text-surface-500 truncate mr-2">{{ $calc['discription'] ?? 'Item' }}</span>
                    <span class="font-semibold text-surface-700 whitespace-nowrap">{{ number_format($calc['amount'] ?? 0, 2) }}</span>
                </div>
                @endforeach
                @php $totalCalc = array_sum(array_column($calculations, 'amount')); @endphp
                <div class="flex justify-between text-sm font-bold pt-2 border-t border-surface-100 mt-2">
                    <span class="text-surface-600">Total</span>
                    <span class="text-primary-600">{{ number_format($totalCalc, 2) }}</span>
                </div>
            </div>
        </x-card>
        @endif
    </div>
</div>

@endsection
