@props([
    'id' => 'data-table',
    'headers' => [],
    'rows' => [],
    'searchable' => true,
    'paginator' => null,
    'striped' => false,
    'selectable' => true,
    'responsive' => true,
    'filterable' => true,
])

<div
    x-data="{
        // ── Data ────────────────────────────────────
        allRows: @js($rows),
        headers: @js($headers),
        headerKeys: Object.keys(@js($headers)),

        // ── Search & Filters ────────────────────────
        search: '',
        columnFilters: {},
        activeQuickFilters: {},
        showColumnFilter: null,
        filterDropdownOpen: false,
        debounceTimer: null,
        debouncedSearch: '',

        // ── Sort ────────────────────────────────────
        sortKey: '',
        sortAsc: true,

        // ── Selection ───────────────────────────────
        selectedRows: [],
        selectAll: false,

        // ── UI State ────────────────────────────────
        compactMode: false,

        // ── Init ────────────────────────────────────
        init() {
            const self = this;
            // Detect compact mode on mobile
            this.compactMode = window.innerWidth < 768;
            window.addEventListener('resize', () => {
                this.compactMode = window.innerWidth < 768;
            });

            // Debounce search handler
            this.$watch('search', function(val) {
                clearTimeout(self.debounceTimer);
                self.debounceTimer = setTimeout(function() {
                    self.debouncedSearch = val;
                }, 200);
            });
        },

        // ── Computed: filtered & sorted rows ────────
        get filteredRows() {
            var rows = this.allRows.slice();
            var self = this;

            // Global search
            if (this.debouncedSearch) {
                var q = this.debouncedSearch.toLowerCase();
                rows = rows.filter(function(row) {
                    return Object.values(row).some(function(v) {
                        return String(v).toLowerCase().indexOf(q) !== -1;
                    });
                });
            }

            // Column-specific filters
            Object.keys(this.columnFilters).forEach(function(key) {
                var filterVal = self.columnFilters[key];
                if (filterVal) {
                    var fv = filterVal.toLowerCase();
                    rows = rows.filter(function(row) {
                        return String(row[key] || '').toLowerCase().indexOf(fv) !== -1;
                    });
                }
            });

            // Quick filter chips (exact match)
            Object.keys(this.activeQuickFilters).forEach(function(key) {
                var values = self.activeQuickFilters[key];
                if (values && values.length > 0) {
                    rows = rows.filter(function(row) {
                        return values.some(function(v) {
                            return String(row[key] || '').toLowerCase() === v.toLowerCase();
                        });
                    });
                }
            });

            // Sort
            if (this.sortKey) {
                var sk = this.sortKey;
                var sa = this.sortAsc;
                rows = rows.slice().sort(function(a, b) {
                    var va = a[sk], vb = b[sk];
                    if (typeof va === 'number') return sa ? va - vb : vb - va;
                    return sa
                        ? String(va).localeCompare(String(vb))
                        : String(vb).localeCompare(String(va));
                });
            }

            return rows;
        },

        get activeFilterCount() {
            var count = 0;
            if (this.search) count++;
            count += Object.values(this.columnFilters).filter(function(v) { return v; }).length;
            Object.values(this.activeQuickFilters).forEach(function(v) {
                if (v && v.length) count++;
            });
            return count;
        },

        // ── Quick Filters (auto‑generated from unique values) ──
        get quickFilters() {
            var filters = [];
            var self = this;
            // Only create quick filters for columns whose key contains 'status' or 'priority'
            this.headerKeys.forEach(function(key) {
                var kl = key.toLowerCase();
                if (kl.indexOf('status') !== -1 || kl.indexOf('priority') !== -1 || kl.indexOf('type') !== -1) {
                    var uniqueValues = [];
                    self.allRows.forEach(function(row) {
                        var val = String(row[key] || '').trim();
                        if (val && uniqueValues.indexOf(val) === -1) {
                            uniqueValues.push(val);
                        }
                    });
                    if (uniqueValues.length > 0 && uniqueValues.length <= 10) {
                        filters.push({ key: key, values: uniqueValues });
                    }
                }
            });
            return filters;
        },

        toggleQuickFilter(filterKey, value) {
            if (!this.activeQuickFilters[filterKey]) {
                this.activeQuickFilters[filterKey] = [];
            }
            var idx = this.activeQuickFilters[filterKey].indexOf(value);
            if (idx === -1) {
                this.activeQuickFilters[filterKey].push(value);
            } else {
                this.activeQuickFilters[filterKey].splice(idx, 1);
                if (this.activeQuickFilters[filterKey].length === 0) {
                    delete this.activeQuickFilters[filterKey];
                }
            }
        },

        isQuickFilterActive(filterKey, value) {
            return this.activeQuickFilters[filterKey] && this.activeQuickFilters[filterKey].indexOf(value) !== -1;
        },

        // ── Column filter toggle ────────────────────
        toggleColumnFilter(key) {
            this.showColumnFilter = this.showColumnFilter === key ? null : key;
        },

        // ── Sort ────────────────────────────────────
        sort(key) {
            if (this.sortKey === key) {
                this.sortAsc = !this.sortAsc;
            } else {
                this.sortKey = key;
                this.sortAsc = true;
            }
        },

        // ── Selection ───────────────────────────────
        toggleAll() {
            this.selectAll = !this.selectAll;
            this.selectedRows = this.selectAll ? this.filteredRows.map(function(_, i) { return i; }) : [];
        },

        // ── Clear all filters ──────────────────────
        clearAllFilters() {
            this.search = '';
            this.debouncedSearch = '';
            this.columnFilters = {};
            this.activeQuickFilters = {};
            this.showColumnFilter = null;
        },

        clipboard(val) {
            navigator.clipboard && navigator.clipboard.writeText(val);
        },

        // ── Alert placeholder ───────────────────────
        showAlert(title, text) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ title: title, text: text, icon: 'info', confirmButtonColor: '#6366f1' });
            } else {
                alert(title + ': ' + text);
            }
        }
    }"
    class="space-y-4"
    id="{{ $id }}-wrapper"
>
    {{-- ════════════════════════════════════════════════
          TOOLBAR
          ════════════════════════════════════════════════ --}}
    <div class="flex flex-col gap-3">
        {{-- Search + Results Row --}}
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
            @if($searchable)
            <div class="relative w-full sm:w-72 lg:w-80">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-surface-400 pointer-events-none" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                <input
                    x-model="search"
                    type="text"
                    placeholder="Search all columns..."
                    class="w-full pl-9 pr-8 py-2.5 text-sm bg-white border border-surface-200 rounded-xl focus:ring-2 focus:ring-primary-500/20 focus:border-primary-300 transition-all placeholder:text-surface-400"
                />
                <button
                    x-show="search"
                    @click="search = ''; debouncedSearch = ''"
                    class="absolute right-2 top-1/2 -translate-y-1/2 p-0.5 rounded-md text-surface-400 hover:text-surface-600 transition-colors"
                >
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
            @endif

            {{-- Results Count --}}
            <div class="flex items-center gap-2 text-sm text-surface-500">
                <span x-text="filteredRows.length" class="font-semibold text-surface-700"></span>
                <span>of</span>
                <span x-text="allRows.length" class="font-semibold text-surface-700"></span>
                <span>results</span>
                <span x-show="activeFilterCount > 0" x-text="'(filtered)'" class="text-primary-500 text-xs font-medium"></span>
            </div>

            {{-- Active Filters --}}
            <div x-show="activeFilterCount > 0" class="flex flex-wrap items-center gap-1.5">
                <template x-for="(values, filterKey) in activeQuickFilters" :key="filterKey">
                    <template x-for="value in values" :key="value">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium bg-primary-50 text-primary-700 rounded-full border border-primary-200">
                            <span x-text="filterKey + ': ' + value"></span>
                            <button @click="toggleQuickFilter(filterKey, value)" class="p-0.5 hover:bg-primary-100 rounded-full transition-colors">
                                <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                            </button>
                        </span>
                    </template>
                </template>
                <button @click="clearAllFilters()" class="inline-flex items-center gap-1 px-2 py-1 text-xs text-danger-600 hover:bg-danger-50 rounded-lg transition-colors">
                    <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    Clear all
                </button>
            </div>
        </div>

        {{-- Quick Filter Chips Row --}}
        <template x-for="qf in quickFilters" :key="qf.key">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-xs text-surface-400 font-medium uppercase tracking-wider mr-1" x-text="qf.key"></span>
                <template x-for="val in qf.values" :key="val">
                    <button
                        @click="toggleQuickFilter(qf.key, val)"
                        :class="isQuickFilterActive(qf.key, val)
                            ? 'bg-primary-600 text-white shadow-sm shadow-primary-500/20'
                            : 'bg-white text-surface-600 border border-surface-200 hover:border-surface-300 hover:bg-surface-50'"
                        class="px-3 py-1.5 text-xs font-medium rounded-full transition-all duration-200"
                        x-text="val"
                    ></button>
                </template>
            </div>
        </template>
    </div>

    {{-- ════════════════════════════════════════════════
          TABLE CONTAINER
          ════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-2xl border border-surface-200/60 shadow-sm overflow-hidden">

        {{-- ── DESKTOP TABLE (md+) ────────────────── --}}
        <div class="hidden md:block overflow-x-auto" @if(!$responsive)style="display:block !important"@endif>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-surface-200 bg-surface-50/80">
                        @if($selectable)
                        <th class="w-10 px-4 py-3.5">
                            <input
                                type="checkbox"
                                :checked="selectAll"
                                @change="toggleAll()"
                                class="w-4 h-4 rounded-md border-surface-300 text-primary-600 focus:ring-primary-500/20 cursor-pointer"
                            />
                        </th>
                        @endif
                        @foreach($headers as $key => $label)
                            <th class="px-4 py-3.5 text-left text-xs font-semibold text-surface-500 uppercase tracking-wider whitespace-nowrap group">
                                <div class="flex items-center gap-1.5">
                                    {{-- Sort toggle --}}
                                    <span
                                        class="cursor-pointer select-none hover:text-surface-700 transition-colors"
                                        @click="sort('{{ $key }}')"
                                    >{{ $label }}</span>
                                    <span x-show="sortKey === '{{ $key }}'" class="text-primary-500">
                                        <svg class="w-3 h-3 transition-transform" :class="sortAsc ? '' : 'rotate-180'" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                    </span>
                                    {{-- Column filter toggle --}}
                                    @if($filterable)
                                    <button
                                        @click="toggleColumnFilter('{{ $key }}')"
                                        class="ml-1 p-0.5 rounded opacity-0 group-hover:opacity-100 hover:bg-surface-200 transition-all"
                                        :class="{ 'opacity-100 bg-primary-100 text-primary-600': showColumnFilter === '{{ $key }}' }"
                                    >
                                        <svg class="w-3 h-3 text-surface-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 0 1-.659 1.591l-5.432 5.432a2.25 2.25 0 0 0-.659 1.591v2.927a2.25 2.25 0 0 1-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 0 0-.659-1.591L3.659 7.409A2.25 2.25 0 0 1 3 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0 1 12 3Z"/></svg>
                                    </button>
                                    @endif
                                </div>
                                {{-- Inline column filter input --}}
                                @if($filterable)
                                <div
                                    x-show="showColumnFilter === '{{ $key }}'"
                                    x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="opacity-100 translate-y-0"
                                    x-transition:leave-end="opacity-0 -translate-y-1"
                                    class="mt-2"
                                >
                                    <input
                                        x-model="columnFilters['{{ $key }}']"
                                        type="text"
                                        placeholder="Filter {{ $label }}..."
                                        class="w-full px-2.5 py-1.5 text-xs bg-white border border-surface-200 rounded-lg focus:ring-1 focus:ring-primary-500/20 focus:border-primary-300"
                                        @click.stop
                                    />
                                </div>
                                @endif
                            </th>
                        @endforeach
                        <th class="w-10 px-4 py-3.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-100">
                    <template x-for="(row, index) in filteredRows" :key="index">
                        <tr
                            class="transition-colors duration-150"
                            :class="{
                                'bg-primary-50/30': selectedRows.includes(index),
                                @if($striped) 'even:bg-surface-50/60': true, @endif
                            }"
                            @if(!$striped)
                            @mouseenter="$el.classList.add('bg-surface-50/60')"
                            @mouseleave="if (!selectedRows.includes(index)) $el.classList.remove('bg-surface-50/60')"
                            @endif
                        >
                            @if($selectable)
                            <td class="px-4 py-3.5">
                                <input
                                    type="checkbox"
                                    :value="index"
                                    x-model="selectedRows"
                                    class="w-4 h-4 rounded-md border-surface-300 text-primary-600 focus:ring-primary-500/20 cursor-pointer"
                                />
                            </td>
                            @endif
                            @foreach($headers as $key => $label)
                                <td class="px-4 py-3.5">
                                    {{-- Smart rendering based on column key name --}}
                                    <template x-if="{{ var_export(str_contains(strtolower($key), 'status') || str_contains(strtolower($key), 'priority'), true) }}">
                                        <span
                                            x-text="row.{{ $key }}"
                                            class="inline-flex px-2.5 py-1 text-xs font-semibold rounded-full whitespace-nowrap"
                                            :class="(() => {
                                                var v = String(row.{{ $key }} || '').toLowerCase();
                                                if (v.indexOf('active') !== -1 || v.indexOf('completed') !== -1 || v.indexOf('success') !== -1 || v.indexOf('approved') !== -1 || v.indexOf('present') !== -1 || v === 'done' || v.indexOf('resolved') !== -1 || v === 'shipped' || v === 'delivered') return 'bg-success-50 text-success-700 ring-1 ring-inset ring-success-200/60';
                                                if (v.indexOf('progress') !== -1 || v.indexOf('processing') !== -1 || v.indexOf('pending') !== -1 || v.indexOf('review') !== -1 || v === 'open' || v.indexOf('planned') !== -1) return 'bg-primary-50 text-primary-700 ring-1 ring-inset ring-primary-200/60';
                                                if (v.indexOf('hold') !== -1 || v.indexOf('suspended') !== -1 || v.indexOf('warning') !== -1 || v === 'medium') return 'bg-warning-50 text-warning-700 ring-1 ring-inset ring-warning-200/60';
                                                if (v.indexOf('delay') !== -1 || v.indexOf('failed') !== -1 || v.indexOf('reject') !== -1 || v.indexOf('absent') !== -1 || v.indexOf('inactive') !== -1 || v.indexOf('leave') !== -1 || v.indexOf('cancel') !== -1 || v === 'high') return 'bg-danger-50 text-danger-700 ring-1 ring-inset ring-danger-200/60';
                                                if (v === 'low') return 'bg-surface-100 text-surface-600 ring-1 ring-inset ring-surface-300';
                                                return 'bg-surface-100 text-surface-600 ring-1 ring-inset ring-surface-300';
                                            })()"
                                        ></span>
                                    </template>
                                    <template x-if="{{ var_export(str_contains(strtolower($key), 'progress'), true) }}">
                                        <div class="flex items-center gap-2 min-w-[100px]">
                                            <div class="flex-1 h-2 bg-surface-100 rounded-full overflow-hidden">
                                                <div
                                                    class="h-full rounded-full bg-gradient-to-r transition-all duration-500"
                                                    :class="(() => {
                                                        var v = parseInt(String(row.{{ $key }}).replace('%',''), 10);
                                                        if (v >= 80) return 'from-success-400 to-success-500';
                                                        if (v >= 50) return 'from-primary-400 to-primary-500';
                                                        return 'from-warning-400 to-warning-500';
                                                    })()"
                                                    :style="'width:' + String(row.{{ $key }}).replace('%','') + '%'"
                                                ></div>
                                            </div>
                                            <span x-text="row.{{ $key }}" class="text-xs font-semibold text-surface-500 whitespace-nowrap"></span>
                                        </div>
                                    </template>
                                    <template x-if="{{ var_export(!str_contains(strtolower($key), 'status') && !str_contains(strtolower($key), 'priority') && !str_contains(strtolower($key), 'progress'), true) }}">
                                        <span
                                            x-text="row.{{ $key }}"
                                            class="text-surface-700 whitespace-nowrap"
                                            :class="{
                                                'font-medium text-surface-800': {{ var_export(str_contains(strtolower($key), 'name') || str_contains(strtolower($key), 'title') || str_contains(strtolower($key), 'client'), true) }},
                                                'text-primary-600': {{ var_export(str_contains(strtolower($key), 'email'), true) }},
                                            }"
                                        ></span>
                                    </template>
                                </td>
                            @endforeach
                            {{-- Row actions --}}
                            <td class="px-4 py-3.5">
                                <div class="relative" x-data="{ open: false }">
                                    <button @click="open = !open" class="p-1.5 rounded-lg text-surface-400 hover:text-surface-600 hover:bg-surface-100 transition-colors">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM12.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM18.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/></svg>
                                    </button>
                                    <div
                                        x-show="open"
                                        @click.outside="open = false"
                                        class="absolute right-0 top-full mt-1 w-40 bg-white rounded-xl shadow-lg border border-surface-200 py-1 z-20"
                                        x-cloak
                                    >
                                        <button @click="open = false; clipboard(row.name || Object.values(row)[0]); showAlert('Copied', 'Value copied to clipboard')" class="w-full flex items-center gap-2 px-3 py-2 text-xs text-surface-600 hover:bg-surface-50 transition-colors">
                                            <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184"/></svg> Copy
                                        </button>
                                        <button @click="open = false" class="w-full flex items-center gap-2 px-3 py-2 text-xs text-surface-600 hover:bg-surface-50 transition-colors">
                                            <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/></svg> Edit
                                        </button>
                                        <button @click="open = false" class="w-full flex items-center gap-2 px-3 py-2 text-xs text-danger-600 hover:bg-danger-50 transition-colors">
                                            <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg> Delete
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>

                    {{-- Empty State --}}
                    <tr x-show="filteredRows.length === 0">
                        <td colspan="{{ count($headers) + ($selectable ? 1 : 0) + 1 }}" class="px-4 py-16">
                            <div class="flex flex-col items-center justify-center text-center">
                                <div class="w-16 h-16 mb-4 rounded-2xl bg-surface-100 flex items-center justify-center">
                                    <svg class="w-8 h-8 text-surface-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        @if($searchable)
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                                        @else
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m6 4.125 2.25 2.25m0 0 2.25 2.25M12 10.875l2.25-2.25M12 10.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/>
                                        @endif
                                    </svg>
                                </div>
                                <h4 class="text-sm font-semibold text-surface-700 mb-1" x-text="search || activeFilterCount > 0 ? 'No results found' : 'No data available'"></h4>
                                <p class="text-xs text-surface-400 max-w-xs" x-text="search || activeFilterCount > 0 ? 'Try adjusting your search or filter criteria.' : 'There are no entries to display at this time.'"></p>
                                <button
                                    x-show="activeFilterCount > 0"
                                    @click="clearAllFilters()"
                                    class="mt-3 px-4 py-2 text-xs font-semibold text-primary-600 bg-primary-50 hover:bg-primary-100 rounded-lg transition-colors"
                                >Clear all filters</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- ── MOBILE CARD VIEW (< md) ────────────────── --}}
        @if($responsive)
        <div class="md:hidden">
            <div class="divide-y divide-surface-100">
                <template x-for="(row, index) in filteredRows" :key="'card-' + index">
                    <div class="p-4 space-y-2.5 hover:bg-surface-50/60 transition-colors" :class="{ 'bg-primary-50/30': selectedRows.includes(index) }">
                        {{-- Select checkbox + Actions --}}
                        <div class="flex items-center justify-between">
                            @if($selectable)
                            <input
                                type="checkbox"
                                :value="index"
                                x-model="selectedRows"
                                class="w-4 h-4 rounded-md border-surface-300 text-primary-600 focus:ring-primary-500/20 cursor-pointer"
                            />
                            @endif
                            <div class="relative" x-data="{ open: false }">
                                <button @click="open = !open" class="p-1.5 rounded-lg text-surface-400 hover:text-surface-600 hover:bg-surface-100 transition-colors">
                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM12.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM18.75 12a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/></svg>
                                </button>
                                <div x-show="open" @click.outside="open = false" class="absolute right-0 top-full mt-1 w-40 bg-white rounded-xl shadow-lg border border-surface-200 py-1 z-20" x-cloak>
                                    <button @click="open = false; clipboard(row.name || Object.values(row)[0]); showAlert('Copied', 'Value copied to clipboard')" class="w-full flex items-center gap-2 px-3 py-2 text-xs text-surface-600 hover:bg-surface-50 transition-colors">
                                        <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184"/></svg> Copy
                                    </button>
                                    <button @click="open = false" class="w-full flex items-center gap-2 px-3 py-2 text-xs text-surface-600 hover:bg-surface-50 transition-colors">
                                        <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/></svg> Edit
                                    </button>
                                    <button @click="open = false" class="w-full flex items-center gap-2 px-3 py-2 text-xs text-danger-600 hover:bg-danger-50 transition-colors">
                                        <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg> Delete
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Key-value pairs --}}
                        @foreach($headers as $key => $label)
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-xs text-surface-400 uppercase tracking-wider shrink-0">{{ $label }}</span>
                                <span class="text-sm text-surface-700 text-right font-medium" x-text="row.{{ $key }}"></span>
                            </div>
                        @endforeach
                    </div>
                </template>

                {{-- Mobile Empty State --}}
                <div x-show="filteredRows.length === 0" class="px-4 py-16">
                    <div class="flex flex-col items-center justify-center text-center">
                        <div class="w-16 h-16 mb-4 rounded-2xl bg-surface-100 flex items-center justify-center">
                            <svg class="w-8 h-8 text-surface-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                            </svg>
                        </div>
                        <h4 class="text-sm font-semibold text-surface-700 mb-1">No results found</h4>
                        <p class="text-xs text-surface-400 max-w-xs">Try adjusting your search or filter criteria.</p>
                        <button x-show="activeFilterCount > 0" @click="clearAllFilters()" class="mt-3 px-4 py-2 text-xs font-semibold text-primary-600 bg-primary-50 hover:bg-primary-100 rounded-lg transition-colors">Clear all filters</button>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- ════════════════════════════════════════════
              PAGINATION
              ════════════════════════════════════════════ --}}
        @if($paginator)
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-6 py-4 border-t border-surface-100 bg-surface-50/50">
                <p class="text-xs text-surface-500">
                    Showing <span class="font-semibold text-surface-700">1</span> to <span class="font-semibold text-surface-700" x-text="Math.min(10, filteredRows.length)"></span> of <span class="font-semibold text-surface-700" x-text="filteredRows.length"></span> results
                </p>
                <div class="flex items-center gap-1">
                    <button class="inline-flex items-center justify-center w-8 h-8 text-xs font-medium rounded-lg text-surface-400 bg-surface-100 cursor-not-allowed" disabled>
                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                    </button>
                    <button class="inline-flex items-center justify-center w-8 h-8 text-xs font-semibold rounded-lg bg-primary-600 text-white shadow-sm">1</button>
                    <button class="inline-flex items-center justify-center w-8 h-8 text-xs font-medium rounded-lg text-surface-600 hover:bg-surface-100 transition-colors">2</button>
                    <button class="inline-flex items-center justify-center w-8 h-8 text-xs font-medium rounded-lg text-surface-600 hover:bg-surface-100 transition-colors">3</button>
                    <span class="px-1 text-surface-400 text-xs">...</span>
                    <button class="inline-flex items-center justify-center w-8 h-8 text-xs font-medium rounded-lg text-surface-600 hover:bg-surface-100 transition-colors">10</button>
                    <button class="inline-flex items-center justify-center w-8 h-8 text-xs font-medium rounded-lg text-surface-600 hover:bg-surface-100 transition-colors">
                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>
