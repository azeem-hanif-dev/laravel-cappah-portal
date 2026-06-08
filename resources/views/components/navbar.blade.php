<header
    class="sticky top-0 z-30 bg-white/80 backdrop-blur-xl border-b border-surface-200/60"
    x-data="{ profileOpen: false, searchOpen: false }"
>
    <div class="flex items-center justify-between h-16 px-4 lg:px-6">
        <!-- Left Section -->
        <div class="flex items-center gap-3">
            <!-- Mobile Menu Toggle -->
            <button
                @click="$store.sidebar.toggleMobile()"
                class="lg:hidden p-2 -ml-2 rounded-xl text-surface-500 hover:text-surface-700 hover:bg-surface-100 transition-colors"
            >
                <x-icons.icon name="menu" class="w-5 h-5" />
            </button>

            <!-- Desktop Sidebar Toggle -->
            <button
                @click="$store.sidebar.toggle()"
                class="hidden lg:flex p-2 rounded-xl text-surface-400 hover:text-surface-600 hover:bg-surface-100 transition-all duration-200"
            >
                <x-icons.icon name="sidebar" class="w-5 h-5" />
            </button>

            <!-- Breadcrumbs -->
            <nav class="hidden sm:flex items-center gap-1.5 text-sm">
                <a href="{{ route('dashboard') }}" class="text-surface-400 hover:text-primary-500 transition-colors shrink-0">
                    <x-icons.icon name="dashboard" class="w-4 h-4" />
                </a>
                @if(View::hasSection('breadcrumbs'))
                    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300 shrink-0" />
                    <span class="text-surface-700 font-medium truncate">@yield('breadcrumbs')</span>
                @else
                    <x-icons.icon name="chevron-right" class="w-3 h-3 text-surface-300 shrink-0" />
                    <span class="text-surface-700 font-medium">@yield('title', 'Dashboard')</span>
                @endif
            </nav>
        </div>

        <!-- Right Section -->
        <div class="flex items-center gap-2">
            <!-- Global Search -->
            <div class="relative" x-data="{ open: false, query: '' }">
                <!-- Search Trigger -->
                <button
                    @click="open = !open; if(open) { $nextTick(() => $refs.searchInput.focus()) }"
                    class="p-2 rounded-xl text-surface-400 hover:text-surface-600 hover:bg-surface-100 transition-all duration-200"
                >
                    <x-icons.icon name="search" class="w-5 h-5" />
                </button>

                <!-- Search Dropdown -->
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                    @click.outside="open = false"
                    class="absolute right-0 top-full mt-2 w-80 bg-white rounded-2xl shadow-xl border border-surface-200 overflow-hidden z-50"
                    x-cloak
                >
                    <div class="p-3">
                        <div class="relative">
                            <x-icons.icon name="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-surface-400" />
                            <input
                                x-ref="searchInput"
                                x-model="query"
                                type="text"
                                placeholder="Search anything..."
                                class="w-full pl-9 pr-4 py-2.5 text-sm bg-surface-50 border-0 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:bg-white transition-all"
                                @keydown.escape="open = false"
                            />
                        </div>
                    </div>
                    <div class="border-t border-surface-100 px-3 py-2">
                        <p class="text-[10px] font-semibold text-surface-400 uppercase tracking-wider px-2 mb-1">Quick Actions</p>
                        <button class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-surface-600 hover:bg-surface-50 transition-colors">
                            <x-icons.icon name="plus" class="w-4 h-4 text-primary-500" />
                            New Project
                        </button>
                        <button class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-surface-600 hover:bg-surface-50 transition-colors">
                            <x-icons.icon name="user-plus" class="w-4 h-4 text-success-500" />
                            Add Employee
                        </button>
                        <button class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm text-surface-600 hover:bg-surface-50 transition-colors">
                            <x-icons.icon name="file-text" class="w-4 h-4 text-info-500" />
                            Generate Report
                        </button>
                    </div>
                </div>
            </div>

            <!-- Notifications -->
            <div class="relative" x-data="{ open: false }">
                <button
                    @click="open = !open"
                    class="relative p-2 rounded-xl text-surface-400 hover:text-surface-600 hover:bg-surface-100 transition-all duration-200"
                >
                    <x-icons.icon name="bell" class="w-5 h-5" />
                    <!-- Notification Badge -->
                    <span
                        class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] flex items-center justify-center text-[10px] font-bold text-white bg-danger-500 rounded-full px-1 ring-2 ring-white"
                        x-text="$store.notifications.unreadCount"
                        x-show="$store.notifications.unreadCount > 0"
                    >2</span>
                </button>

                <!-- Notification Dropdown -->
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                    @click.outside="open = false"
                    class="absolute right-0 top-full mt-2 w-80 bg-white rounded-2xl shadow-xl border border-surface-200 overflow-hidden z-50"
                    x-cloak
                >
                    <div class="flex items-center justify-between px-5 py-3 border-b border-surface-100">
                        <h3 class="text-sm font-semibold text-surface-800">Notifications</h3>
                        <button
                            @click="$store.notifications.markAllRead()"
                            class="text-xs font-medium text-primary-500 hover:text-primary-600 transition-colors"
                        >
                            Mark all read
                        </button>
                    </div>
                    <div class="max-h-[320px] overflow-y-auto divide-y divide-surface-100">
                        <template x-for="item in $store.notifications.items.slice(0, 5)" :key="item.id">
                            <div class="flex gap-3 px-5 py-3 hover:bg-surface-50 transition-colors cursor-pointer"
                                 :class="{ 'bg-primary-50/50': !item.read }">
                                <div class="shrink-0 mt-0.5">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center"
                                         :class="{
                                            'bg-info-100 text-info-600': item.type === 'info',
                                            'bg-warning-100 text-warning-600': item.type === 'warning',
                                            'bg-success-100 text-success-600': item.type === 'success',
                                            'bg-danger-100 text-danger-600': item.type === 'danger'
                                         }">
                                        <x-icons.icon name="info" class="w-4 h-4" x-show="item.type === 'info'" />
                                        <x-icons.icon name="alert-triangle" class="w-4 h-4" x-show="item.type === 'warning'" />
                                        <x-icons.icon name="check-circle" class="w-4 h-4" x-show="item.type === 'success'" />
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-surface-700 truncate" x-text="item.title"></p>
                                    <p class="text-xs text-surface-500 mt-0.5 line-clamp-2" x-text="item.description"></p>
                                    <p class="text-[10px] text-surface-400 mt-1" x-text="item.time"></p>
                                </div>
                                <div x-show="!item.read" class="w-2 h-2 rounded-full bg-primary-500 mt-2 shrink-0"></div>
                            </div>
                        </template>
                    </div>
                    <div class="px-5 py-3 border-t border-surface-100">
                        <a href="{{ route('activity.index') }}" class="block text-center text-xs font-semibold text-primary-500 hover:text-primary-600 transition-colors">
                            View all notifications
                        </a>
                    </div>
                </div>
            </div>

            <!-- Theme Toggle -->
            <button
                @click="$store.theme.toggle()"
                class="p-2 rounded-xl text-surface-400 hover:text-surface-600 hover:bg-surface-100 transition-all duration-200"
            >
                <x-icons.icon name="sun" class="w-5 h-5" x-show="$store.theme.mode === 'dark'" />
                <x-icons.icon name="moon" class="w-5 h-5" x-show="$store.theme.mode === 'light'" />
            </button>

            <!-- User Profile -->
            @php
                $navbarUser = $currentUser ?? null;
                $navbarName = $navbarUser['full_name'] ?? 'Guest';
                $navbarEmail = $navbarUser['email'] ?? '';
                $navbarRole = $navbarUser['user_designation'] ?? 'User';
                $navbarAvatar = 'https://ui-avatars.com/api/?name=' . urlencode($navbarName) . '&background=6366f1&color=fff&size=36&bold=true&font-size=0.35';
            @endphp
            <div class="relative" x-data="{ open: false }">
                <button
                    @click="open = !open"
                    class="flex items-center gap-2.5 p-1.5 pr-3 rounded-xl hover:bg-surface-100 transition-all duration-200"
                >
                    <img
                        src="{{ $navbarAvatar }}"
                        alt="User"
                        class="w-8 h-8 rounded-lg ring-2 ring-surface-200"
                    />
                    <div class="hidden sm:block text-left">
                        <p class="text-sm font-semibold text-surface-700 leading-tight">{{ $navbarName }}</p>
                        <p class="text-[10px] text-surface-400 leading-tight">{{ $navbarRole }}</p>
                    </div>
                    <x-icons.icon name="chevron-down" class="hidden sm:block w-4 h-4 text-surface-400 transition-transform duration-200" ::class="open ? 'rotate-180' : ''" />
                </button>

                <!-- Profile Dropdown -->
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                    @click.outside="open = false"
                    class="absolute right-0 top-full mt-2 w-56 bg-white rounded-2xl shadow-xl border border-surface-200 overflow-hidden z-50"
                    x-cloak
                >
                    <div class="px-4 py-3 border-b border-surface-100">
                        <p class="text-sm font-semibold text-surface-800">{{ $navbarName }}</p>
                        <p class="text-xs text-surface-500">{{ $navbarEmail }}</p>
                    </div>
                    <div class="py-1">
                        <a href="{{ route('profile.index') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-surface-600 hover:bg-surface-50 transition-colors">
                            <x-icons.icon name="user" class="w-4 h-4 text-surface-400" />
                            My Profile
                        </a>
                        <a href="{{ route('settings.index') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-surface-600 hover:bg-surface-50 transition-colors">
                            <x-icons.icon name="settings" class="w-4 h-4 text-surface-400" />
                            Account Settings
                        </a>
                        <a href="{{ route('settings.index') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm text-surface-600 hover:bg-surface-50 transition-colors">
                            <x-icons.icon name="shield" class="w-4 h-4 text-surface-400" />
                            Privacy & Security
                        </a>
                    </div>
                    <div class="border-t border-surface-100 py-1">
                        <form action="{{ route('logout') }}" method="POST" class="w-full">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 text-sm text-danger-600 hover:bg-danger-50 transition-colors">
                                <x-icons.icon name="log-out" class="w-4 h-4" />
                                Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
