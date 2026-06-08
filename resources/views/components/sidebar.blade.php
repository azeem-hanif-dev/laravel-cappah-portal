@props(['menuItems' => []])

@php
// Use dynamic menu from Oracle RBAC if available, otherwise fallback to full defaults
$menuItems = $sidebarMenuItems ?? $menuItems;

if (empty($menuItems)) {
    $menuItems = [
        ['label' => 'Dashboard', 'icon' => 'dashboard', 'route' => 'dashboard', 'type' => 'link'],
        [
            'label' => 'Projects', 'icon' => 'briefcase', 'type' => 'dropdown',
            'children' => [
                ['label' => 'All Projects', 'route' => 'projects.index', 'icon' => 'list'],
                ['label' => 'Project Overview', 'route' => 'projects.overview', 'icon' => 'pie-chart'],
                ['label' => 'Project Planning', 'route' => 'projects.planning', 'icon' => 'calendar'],
                ['label' => 'Work Orders', 'route' => 'projects.workorders', 'icon' => 'clipboard-list'],
                ['label' => 'Add New Project', 'route' => 'projects.create', 'icon' => 'plus'],
            ],
        ],
        [
            'label' => 'Machines', 'icon' => 'cpu', 'type' => 'dropdown',
            'children' => [
                ['label' => 'All Machines', 'route' => 'machines.index', 'icon' => 'list'],
                ['label' => 'Machine Overview', 'route' => 'machines.overview', 'icon' => 'bar-chart-2'],
                ['label' => 'Maintenance', 'route' => 'machines.maintenance', 'icon' => 'tool'],
                ['label' => 'Add Machine', 'route' => 'machines.create', 'icon' => 'plus'],
            ],
        ],
        [
            'label' => 'Molds', 'icon' => 'box', 'type' => 'dropdown',
            'children' => [
                ['label' => 'All Molds', 'route' => 'molds.index', 'icon' => 'list'],
                ['label' => 'Mold Overview', 'route' => 'molds.overview', 'icon' => 'bar-chart-2'],
                ['label' => 'Mold Production', 'route' => 'molds.production', 'icon' => 'activity'],
                ['label' => 'Add Mold', 'route' => 'molds.create', 'icon' => 'plus'],
            ],
        ],
        [
            'label' => 'Products', 'icon' => 'package', 'type' => 'dropdown',
            'children' => [
                ['label' => 'All Products', 'route' => 'products.index', 'icon' => 'list'],
                ['label' => 'Product Overview', 'route' => 'products.overview', 'icon' => 'pie-chart'],
                ['label' => 'QR Codes', 'route' => 'products.qr', 'icon' => 'grid'],
                ['label' => 'Add Product', 'route' => 'products.create', 'icon' => 'plus'],
            ],
        ],
        [
            'label' => 'Production', 'icon' => 'layers', 'type' => 'dropdown',
            'children' => [
                ['label' => 'Production Overview', 'route' => 'production.index', 'icon' => 'bar-chart-2'],
                ['label' => 'Activity Log', 'route' => 'production.activity', 'icon' => 'activity'],
                ['label' => 'Completion', 'route' => 'production.completion', 'icon' => 'check-circle'],
            ],
        ],
        [
            'label' => 'HR Management', 'icon' => 'users', 'type' => 'dropdown',
            'children' => [
                ['label' => 'Dashboard', 'route' => 'hr.index', 'icon' => 'dashboard'],
                ['label' => 'Employees', 'route' => 'hr.employees', 'icon' => 'user-check'],
                ['label' => 'Attendance', 'route' => 'hr.attendance', 'icon' => 'clock'],
                ['label' => 'Leaves', 'route' => 'hr.leaves', 'icon' => 'calendar'],
                ['label' => 'Recruitment', 'route' => 'hr.recruitment', 'icon' => 'user-plus'],
            ],
        ],
        [
            'label' => 'Quality Control', 'icon' => 'shield', 'type' => 'dropdown',
            'children' => [
                ['label' => 'Dashboard', 'route' => 'quality.index', 'icon' => 'dashboard'],
                ['label' => 'Parameters', 'route' => 'quality.parameters', 'icon' => 'sliders'],
                ['label' => 'Reports', 'route' => 'quality.reports', 'icon' => 'file-text'],
            ],
        ],
        ['label' => 'Complaints', 'icon' => 'alert-circle', 'route' => 'complaints.index', 'type' => 'link'],
        ['label' => 'Shipment', 'icon' => 'truck', 'route' => 'shipment.index', 'type' => 'link'],
        ['label' => 'Activity', 'icon' => 'activity', 'route' => 'activity.index', 'type' => 'link'],
        ['label' => 'Administration', 'icon' => 'shield', 'type' => 'dropdown',
            'children' => [
                ['label' => 'User Management', 'route' => 'admin.users', 'icon' => 'users'],
                ['label' => 'User Types', 'route' => 'admin.user-types', 'icon' => 'tag'],
                ['label' => 'Suggestions', 'route' => 'admin.suggestions', 'icon' => 'message-square'],
                ['label' => 'System Settings', 'route' => 'settings.index', 'icon' => 'settings'],
            ],
        ],
    ];
}

// Get user info
$userName = $sidebarUserInfo['name'] ?? ($currentUser['full_name'] ?? 'Guest');
$userRole = $sidebarUserInfo['role'] ?? 'User';
$userAvatar = $sidebarUserInfo['avatar'] ?? ('https://ui-avatars.com/api/?name=' . urlencode($userName) . '&background=6366f1&color=fff&size=40&bold=true&font-size=0.35');
@endphp

<!-- Mobile overlay -->
<div
    x-show="$store.sidebar.mobileOpen"
    x-transition:enter="transition-opacity ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 bg-surface-900/60 backdrop-blur-sm z-40 lg:hidden"
    @click="$store.sidebar.mobileOpen = false"
    x-cloak
></div>

<!-- Sidebar -->
<aside
    class="fixed top-0 left-0 h-full z-50 flex flex-col bg-surface-900 text-white transition-all duration-300 ease-[cubic-bezier(0.16,1,0.3,1)] overflow-hidden"
    :class="{
        'w-[280px]': $store.sidebar.expanded,
        'w-[80px]': !$store.sidebar.expanded,
        'translate-x-0': $store.sidebar.mobileOpen,
        '-translate-x-full lg:translate-x-0': !$store.sidebar.mobileOpen
    }"
    x-data
>
    <!-- Sidebar Background Gradient -->
    <div class="absolute inset-0 bg-gradient-to-b from-surface-800 via-surface-900 to-surface-950 pointer-events-none"></div>

    <!-- Decorative Elements -->
    <div class="absolute top-0 right-0 w-32 h-32 bg-primary-500/10 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2 pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-48 h-48 bg-primary-600/5 rounded-full blur-3xl translate-y-1/2 -translate-x-1/2 pointer-events-none"></div>

    <!-- Logo / Brand -->
    <div class="relative flex items-center h-16 px-5 border-b border-white/10 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
            <!-- Logo Icon -->
            <div class="relative w-9 h-9 rounded-xl bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center shrink-0 shadow-lg shadow-primary-500/25">
                <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                </svg>
            </div>
            <!-- Brand Name -->
            <div class="overflow-hidden transition-all duration-300" :class="$store.sidebar.expanded ? 'opacity-100 w-auto' : 'opacity-0 w-0'">
                <span class="text-lg font-bold tracking-tight text-white whitespace-nowrap">CAPPAH</span>
                <span class="text-[10px] tracking-[0.2em] text-primary-400 font-semibold block leading-none uppercase">Enterprise</span>
            </div>
        </a>

        <!-- Mobile close button -->
        <button
            class="lg:hidden ml-auto p-2 rounded-lg text-surface-400 hover:text-white hover:bg-white/10 transition-colors"
            @click="$store.sidebar.mobileOpen = false"
        >
            <x-icons.icon name="x" class="w-5 h-5" />
        </button>
    </div>

    <!-- Navigation -->
    <nav class="relative flex-1 overflow-y-auto overflow-x-hidden py-4 px-3 scrollbar-thin" x-data="{ activeDropdown: null }">
        <ul class="flex flex-col gap-1">
            @foreach($menuItems as $item)
                @if(($item['type'] ?? 'link') === 'link')
                    <!-- Single Link Item -->
                    <li>
                        <a href="{{ isset($item['route']) ? route($item['route']) : '#' }}"
                           class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-surface-300 hover:text-white hover:bg-white/[0.07] transition-all duration-200"
                           :class="$store.sidebar.expanded ? 'justify-start' : 'justify-center'"
                        >
                            <!-- Active indicator -->
                            @if(request()->routeIs($item['route'] ?? ''))
                                <span class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-primary-500 rounded-r-full"></span>
                            @endif

                            <x-icons.icon name="{{ $item['icon'] }}" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-110" />
                            <span class="text-sm font-medium whitespace-nowrap transition-all duration-300" :class="$store.sidebar.expanded ? 'opacity-100' : 'opacity-0 w-0 hidden'">{{ $item['label'] }}</span>

                            @if(!empty($item['badge']))
                                <span class="ml-auto px-2 py-0.5 text-[10px] font-bold rounded-full bg-danger-500 text-white" :class="$store.sidebar.expanded ? '' : 'hidden'">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    </li>
                @else
                    <!-- Dropdown Item -->
                    <li x-data="{ open: {{ collect($item['children'] ?? [])->contains(fn($c) => request()->routeIs($c['route'] ?? '')) ? 'true' : 'false' }} }">
                        <button
                            @click="open = !open"
                            class="group relative flex items-center gap-3 px-3 py-2.5 rounded-xl text-surface-300 hover:text-white hover:bg-white/[0.07] transition-all duration-200 w-full"
                            :class="$store.sidebar.expanded ? 'justify-start' : 'justify-center'"
                        >
                            <!-- Active indicator -->
                            @php
                                $isActive = false;
                                foreach(($item['children'] ?? []) as $child) {
                                    if(request()->routeIs($child['route'] ?? '')) $isActive = true;
                                }
                            @endphp
                            @if($isActive)
                                <span class="absolute left-0 top-1/2 -translate-y-1/2 w-1 h-8 bg-primary-500 rounded-r-full"></span>
                            @endif

                            <x-icons.icon name="{{ $item['icon'] }}" class="w-5 h-5 shrink-0 transition-transform duration-200 group-hover:scale-110" />
                            <span class="text-sm font-medium whitespace-nowrap flex-1 text-left transition-all duration-300" :class="$store.sidebar.expanded ? 'opacity-100' : 'opacity-0 w-0 hidden'">{{ $item['label'] }}</span>

                            <!-- Chevron, only when expanded -->
                            <span :class="$store.sidebar.expanded ? '' : 'hidden'">
                                <x-icons.icon name="chevron-down" class="w-4 h-4 shrink-0 transition-transform duration-200" ::class="open ? 'rotate-180' : ''" />
                            </span>
                        </button>

                        <!-- Submenu -->
                        <div
                            x-show="open && $store.sidebar.expanded"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-2"
                            x-collapse
                            class="overflow-hidden"
                            x-cloak
                        >
                            <ul class="ml-4 pl-5 py-1 space-y-0.5 border-l border-white/[0.06]">
                                @foreach($item['children'] ?? [] as $child)
                                    <li>
                                        <a href="{{ isset($child['route']) ? route($child['route']) : '#' }}"
                                           class="group flex items-center gap-2.5 px-3 py-2 rounded-lg text-surface-400 hover:text-white hover:bg-white/[0.05] transition-all duration-200 text-sm"
                                        >
                                            <span class="w-1 h-1 rounded-full bg-surface-600 group-hover:bg-primary-400 transition-colors shrink-0"></span>
                                            <span>{{ $child['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>

    <!-- Sidebar Footer -->
    <div class="relative px-3 py-3 border-t border-white/[0.06] shrink-0">
        <!-- Toggle Button -->
        <button
            @click="$store.sidebar.toggle()"
            class="hidden lg:flex items-center justify-center w-full gap-2 px-3 py-2.5 rounded-xl text-surface-400 hover:text-white hover:bg-white/[0.07] transition-all duration-200"
        >
            <x-icons.icon name="chevron-left" class="w-4 h-4 shrink-0 transition-transform duration-300" ::class="$store.sidebar.expanded ? '' : 'rotate-180'" />
            <span class="text-xs font-medium transition-all duration-300 whitespace-nowrap" :class="$store.sidebar.expanded ? 'opacity-100' : 'opacity-0 w-0 hidden'">Collapse Menu</span>
        </button>

        <!-- User Mini Profile -->
        <div class="flex items-center gap-3 mt-2 p-2 rounded-xl hover:bg-white/[0.05] transition-colors cursor-pointer" onclick="window.location='{{ route('profile.index') }}'">
            <div class="relative shrink-0">
                <img src="{{ $userAvatar }}" alt="User" class="w-8 h-8 rounded-lg ring-2 ring-white/20" />
                <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 bg-success-500 rounded-full ring-2 ring-surface-900"></span>
            </div>
            <div class="flex-1 min-w-0 transition-all duration-300" :class="$store.sidebar.expanded ? 'opacity-100' : 'opacity-0 w-0 hidden'">
                <p class="text-xs font-semibold text-white truncate">{{ $userName }}</p>
                <p class="text-[10px] text-surface-400 truncate">{{ $userRole }}</p>
            </div>
        </div>
    </div>
</aside>
