@extends('components.layouts.app')

@section('title', 'Employee Detail')

@section('content')
@php
    $employee = $employee ?? [];
    $activeTab = $activeTab ?? 'overview';
@endphp

<div class="flex items-center gap-2 text-sm mb-6">
    <a href="{{ route('hr.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">HR</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <a href="{{ route('hr.employees') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Employees</a>
    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
    <span class="text-surface-700 font-medium">{{ $employee['full_name'] ?? $employee['name'] ?? 'Employee Detail' }}</span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="space-y-6">
        <x-card class="text-center">
            <div class="w-24 h-24 rounded-2xl bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center mx-auto mb-4 shadow-lg shadow-primary-500/25">
                @if(!empty($employee['photo']))
                    <img src="{{ $employee['photo'] }}" alt="Photo" class="w-full h-full rounded-2xl object-cover" />
                @else
                    <span class="text-3xl font-bold text-white">{{ strtoupper(substr($employee['full_name'] ?? $employee['name'] ?? '?', 0, 2)) }}</span>
                @endif
            </div>
            <h2 class="text-lg font-bold text-surface-900">{{ $employee['full_name'] ?? $employee['name'] ?? 'N/A' }}</h2>
            <p class="text-sm text-surface-500">{{ $employee['designation'] ?? $employee['role'] ?? 'N/A' }}</p>
            <p class="text-xs text-surface-400 mt-1">{{ $employee['department_name'] ?? $employee['department'] ?? '' }}</p>

            @php $rating = $employee['rating'] ?? $employee['performance_rating'] ?? 0; @endphp
            @if($rating > 0)
                <div class="mt-4 pt-4 border-t border-surface-100">
                    <p class="text-xs text-surface-400 mb-2">Performance Rating</p>
                    <div class="flex items-center justify-center gap-0.5">
                        @for($i = 1; $i <= 5; $i++)
                            <x-icons.icon name="star" class="w-5 h-5 {{ $i <= $rating ? 'text-warning-400' : 'text-surface-200' }}" />
                        @endfor
                    </div>
                </div>
            @endif

            <div class="mt-4 pt-4 border-t border-surface-100">
                <x-button variant="outline" size="sm" icon="edit" class="w-full justify-center">Edit Profile</x-button>
            </div>
        </x-card>
    </div>

    <div class="lg:col-span-2 space-y-6">
        <x-card>
            <x-slot name="header">Personal Information</x-slot>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Employee Code</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $employee['employee_code'] ?? $employee['code'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Full Name</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $employee['full_name'] ?? $employee['name'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Father Name</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $employee['father_name'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Joining Date</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $employee['joining_date'] ?? $employee['join_date'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Designation</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $employee['designation'] ?? $employee['role'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Mobile</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $employee['mobile'] ?? $employee['phone'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Email</dt>
                    <dd class="text-sm font-semibold text-primary-600 mt-0.5">{{ $employee['email'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Date of Birth</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">{{ $employee['dob'] ?? $employee['date_of_birth'] ?? 'N/A' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Pay</dt>
                    <dd class="text-sm font-semibold text-surface-800 mt-0.5">
                        {{ !empty($employee['pay']) ? 'Rs. ' . number_format($employee['pay']) : 'N/A' }}
                    </dd>
                </div>
            </dl>
        </x-card>

        <x-card padding="p-0">
            <div class="overflow-x-auto">
                <div class="flex border-b border-surface-100 px-2">
                    @php
                        $tabs = [
                            'overview' => 'Overview',
                            'jd' => 'JD',
                            'leaves' => 'Leaves',
                            'loans' => 'Loans',
                            'ot' => 'OT',
                            'projects' => 'Projects',
                            'attendance' => 'Attendance',
                            'locations' => 'Locations',
                            'rating' => 'Rating',
                            'files' => 'Files',
                            'comments' => 'Comments',
                        ];
                    @endphp
                    @foreach($tabs as $tabKey => $tabLabel)
                        <a href="{{ request()->url() }}?tab={{ $tabKey }}"
                           class="shrink-0 px-4 py-3 text-sm font-medium border-b-2 transition-colors {{ $activeTab === $tabKey ? 'border-primary-600 text-primary-600' : 'border-transparent text-surface-500 hover:text-surface-700 hover:border-surface-300' }}">
                            {{ $tabLabel }}
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="p-6">
                @if($activeTab === 'overview')
                    <p class="text-sm text-surface-600">Select a tab to view detailed information for this employee.</p>
                @elseif($activeTab === 'rating')
                    <div class="space-y-4">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-medium text-surface-600">Performance Rating:</span>
                            <div class="flex items-center gap-0.5">
                                @for($i = 1; $i <= 5; $i++)
                                    <x-icons.icon name="star" class="w-5 h-5 {{ $i <= ($employee['rating'] ?? 0) ? 'text-warning-400' : 'text-surface-200' }}" />
                                @endfor
                            </div>
                        </div>
                    </div>
                @else
                    <div class="flex flex-col items-center justify-center py-6 text-center">
                        <div class="w-12 h-12 rounded-xl bg-surface-100 flex items-center justify-center mb-3">
                            <x-icons.icon name="folder" class="w-6 h-6 text-surface-400" />
                        </div>
                        <p class="text-sm text-surface-500">Content for "{{ $tabs[$activeTab] ?? 'Overview' }}" tab will be loaded here.</p>
                    </div>
                @endif
            </div>
        </x-card>
    </div>
</div>

@endsection
