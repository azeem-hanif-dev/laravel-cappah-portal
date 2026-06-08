@extends('components.layouts.app')

@section('content')
    @section('title', 'Project Details')

    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-sm mb-6">
        <a href="{{ route('projects.index') }}" class="text-surface-400 hover:text-primary-500 transition-colors">Projects</a>
        <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300" />
        <span class="text-surface-700 font-medium">Alpha Manufacturing Line</span>
    </div>

    <!-- Header -->
    <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center shadow-lg shadow-primary-500/20">
                <x-icons.icon name="briefcase" class="w-6 h-6 text-white" />
            </div>
            <div>
                <h1 class="text-2xl font-bold text-surface-900">Alpha Manufacturing Line</h1>
                <div class="flex items-center gap-2 mt-1">
                    <x-badge variant="primary" dot>In Progress</x-badge>
                    <span class="text-sm text-surface-400">Project #PRJ-001</span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <x-button variant="outline" size="sm" icon="edit">Edit</x-button>
            <x-button variant="primary" size="sm" icon="download">Export</x-button>
            <x-button variant="ghost" size="sm" icon="more-horizontal" />
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Progress Card -->
            <x-card>
                <x-slot name="header">Project Progress</x-slot>
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-surface-600">Overall Completion</span>
                        <span class="text-sm font-bold text-primary-600">75%</span>
                    </div>
                    <div class="w-full h-3 bg-surface-100 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-primary-500 to-primary-600 rounded-full w-3/4 transition-all duration-1000"></div>
                    </div>
                    <div class="grid grid-cols-3 sm:grid-cols-3 gap-3 sm:gap-4 pt-2">
                        <div class="text-center p-3 bg-surface-50 rounded-xl">
                            <p class="text-lg font-bold text-surface-800">12</p>
                            <p class="text-xs text-surface-500">Tasks Done</p>
                        </div>
                        <div class="text-center p-3 bg-surface-50 rounded-xl">
                            <p class="text-lg font-bold text-surface-800">4</p>
                            <p class="text-xs text-surface-500">In Progress</p>
                        </div>
                        <div class="text-center p-3 bg-surface-50 rounded-xl">
                            <p class="text-lg font-bold text-surface-800">2</p>
                            <p class="text-xs text-surface-500">Pending</p>
                        </div>
                    </div>
                </div>
            </x-card>

            <!-- Project Details -->
            <x-card>
                <x-slot name="header">Project Details</x-slot>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Client</dt>
                        <dd class="text-sm font-semibold text-surface-800 mt-0.5">TechCorp Ltd</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Project Manager</dt>
                        <dd class="text-sm font-semibold text-surface-800 mt-0.5">Sarah Johnson</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Start Date</dt>
                        <dd class="text-sm font-semibold text-surface-800 mt-0.5">Jan 15, 2026</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Deadline</dt>
                        <dd class="text-sm font-semibold text-surface-800 mt-0.5">Jun 15, 2026</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Budget</dt>
                        <dd class="text-sm font-semibold text-surface-800 mt-0.5">$125,000</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Team Size</dt>
                        <dd class="text-sm font-semibold text-surface-800 mt-0.5">8 Members</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-surface-400 uppercase tracking-wider">Description</dt>
                        <dd class="text-sm text-surface-600 mt-1">Design and implementation of an advanced manufacturing line for TechCorp's next-generation product assembly. Includes automated conveyor systems, robotic arms integration, and quality control checkpoints.</dd>
                    </div>
                </dl>
            </x-card>

            <!-- Recent Tasks -->
            <x-card>
                <x-slot name="header">
                    <span>Recent Tasks</span>
                    <x-slot name="action">
                        <x-button variant="ghost" size="xs" icon="plus">Add Task</x-button>
                    </x-slot>
                </x-slot>
                <div class="space-y-3">
                    @foreach([
                        ['title' => 'Conveyor system installation', 'status' => 'Completed', 'assignee' => 'Mike Chen', 'date' => 'May 20'],
                        ['title' => 'Robotic arm calibration', 'status' => 'In Progress', 'assignee' => 'Anna Lee', 'date' => 'May 25'],
                        ['title' => 'Quality sensor testing', 'status' => 'Pending', 'assignee' => 'Tom Wilson', 'date' => 'Jun 01'],
                        ['title' => 'PLC programming review', 'status' => 'Completed', 'assignee' => 'David Kim', 'date' => 'May 18'],
                        ['title' => 'Safety inspection', 'status' => 'In Progress', 'assignee' => 'Lisa Brown', 'date' => 'May 28'],
                    ] as $task)
                        <div class="flex items-center justify-between py-2.5 border-b border-surface-100 last:border-0">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" class="w-4 h-4 rounded-md border-surface-300 text-primary-600 focus:ring-primary-500/20" {{ $task['status'] === 'Completed' ? 'checked' : '' }} />
                                <span class="text-sm text-surface-700">{{ $task['title'] }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                @php $color = $task['status'] === 'Completed' ? 'success' : ($task['status'] === 'In Progress' ? 'primary' : 'warning'); @endphp
                                <x-badge variant="{{ $color }}" size="xs">{{ $task['status'] }}</x-badge>
                                <span class="text-xs text-surface-400">{{ $task['assignee'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Team Members -->
            <x-card>
                <x-slot name="header">Team Members</x-slot>
                <div class="space-y-3">
                    @foreach([
                        ['name' => 'Sarah Johnson', 'role' => 'Project Manager', 'avatar' => 'SJ'],
                        ['name' => 'Mike Chen', 'role' => 'Lead Engineer', 'avatar' => 'MC'],
                        ['name' => 'Anna Lee', 'role' => 'Designer', 'avatar' => 'AL'],
                        ['name' => 'David Kim', 'role' => 'Developer', 'avatar' => 'DK'],
                        ['name' => 'Tom Wilson', 'role' => 'QA Engineer', 'avatar' => 'TW'],
                    ] as $member)
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-primary-100 text-primary-600 flex items-center justify-center text-xs font-bold">{{ $member['avatar'] }}</div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-surface-700 truncate">{{ $member['name'] }}</p>
                                <p class="text-xs text-surface-400">{{ $member['role'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <!-- Timeline -->
            <x-card>
                <x-slot name="header">Project Timeline</x-slot>
                <div class="relative pl-6 space-y-5 border-l-2 border-surface-100">
                    @foreach([
                        ['title' => 'Project Kickoff', 'date' => 'Jan 15, 2026', 'done' => true],
                        ['title' => 'Design Phase Complete', 'date' => 'Feb 28, 2026', 'done' => true],
                        ['title' => 'Development Sprint 1', 'date' => 'Mar 20, 2026', 'done' => true],
                        ['title' => 'Testing Phase', 'date' => 'May 01, 2026', 'done' => false],
                        ['title' => 'Final Delivery', 'date' => 'Jun 15, 2026', 'done' => false],
                    ] as $milestone)
                        <div class="relative">
                            <div class="absolute -left-[25px] w-3 h-3 rounded-full {{ $milestone['done'] ? 'bg-primary-500' : 'bg-surface-300' }} ring-4 ring-white mt-1"></div>
                            <p class="text-sm font-medium text-surface-700">{{ $milestone['title'] }}</p>
                            <p class="text-xs text-surface-400">{{ $milestone['date'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <!-- Quick Actions -->
            <x-card>
                <x-slot name="header">Quick Actions</x-slot>
                <div class="space-y-2">
                    <x-button variant="outline" size="sm" icon="plus" class="w-full justify-start">Add Task</x-button>
                    <x-button variant="outline" size="sm" icon="upload" class="w-full justify-start">Upload File</x-button>
                    <x-button variant="outline" size="sm" icon="message-square" class="w-full justify-start">Add Comment</x-button>
                    <x-button variant="outline" size="sm" icon="printer" class="w-full justify-start">Print Report</x-button>
                </div>
            </x-card>
        </div>
    </div>

@endsection
