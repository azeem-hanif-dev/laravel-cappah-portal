import './bootstrap';

import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';

// Make Alpine available globally (before inline scripts run)
window.Alpine = Alpine;

// Make ApexCharts available globally
window.ApexCharts = ApexCharts;

// Process queued Alpine.data registrations from inline scripts
// Inline scripts push functions here that call Alpine.data(...)
// because they run before the module script sets window.Alpine
if (window.__alpineDataQueue) {
    window.__alpineDataQueue.forEach(fn => { try { fn(Alpine); } catch (e) { console.error('Error registering Alpine data:', e); } });
    delete window.__alpineDataQueue;
}

// ============================================
// GLOBAL ALPINE STORE: Sidebar State
// ============================================
Alpine.store('sidebar', {
    expanded: true,
    mobileOpen: false,
    activeMenu: null,
    pinned: true,

    toggle() {
        this.expanded = !this.expanded;
    },

    toggleMobile() {
        this.mobileOpen = !this.mobileOpen;
    },

    setActiveMenu(menuId) {
        this.activeMenu = this.activeMenu === menuId ? null : menuId;
    },

    isActiveMenu(menuId) {
        return this.activeMenu === menuId;
    }
});

// ============================================
// GLOBAL ALPINE STORE: Notifications
// ============================================
Alpine.store('notifications', {
    open: false,
    items: [
        {
            id: 1,
            title: 'New project assigned',
            description: 'Project "Alpha Build" has been assigned to your team',
            time: '5 min ago',
            type: 'info',
            read: false
        },
        {
            id: 2,
            title: 'Machine maintenance due',
            description: 'CNC Machine #14 requires scheduled maintenance',
            time: '1 hour ago',
            type: 'warning',
            read: false
        },
        {
            id: 3,
            title: 'Quality check completed',
            description: 'Batch #Q234 passed all quality parameters',
            time: '3 hours ago',
            type: 'success',
            read: true
        },
        {
            id: 4,
            title: 'Complaint resolved',
            description: 'Complaint #CMP-089 has been marked as resolved',
            time: '5 hours ago',
            type: 'success',
            read: true
        },
        {
            id: 5,
            title: 'New employee onboarded',
            description: 'Sarah Johnson has joined the Engineering department',
            time: '1 day ago',
            type: 'info',
            read: true
        },
    ],

    get unreadCount() {
        return this.items.filter(i => !i.read).length;
    },

    toggle() {
        this.open = !this.open;
    },

    markAllRead() {
        this.items.forEach(i => i.read = true);
    },

    markRead(id) {
        const item = this.items.find(i => i.id === id);
        if (item) item.read = true;
    }
});

// ============================================
// GLOBAL ALPINE STORE: Search
// ============================================
Alpine.store('search', {
    open: false,
    query: '',

    toggle() {
        this.open = !this.open;
        if (this.open) {
            this.$nextTick(() => {
                document.getElementById('global-search-input')?.focus();
            });
        }
    },

    close() {
        this.open = false;
        this.query = '';
    }
});

// ============================================
// GLOBAL ALPINE STORE: Theme
// ============================================
Alpine.store('theme', {
    mode: localStorage.getItem('theme') || 'light',

    toggle() {
        this.mode = this.mode === 'light' ? 'dark' : 'light';
        localStorage.setItem('theme', this.mode);
        document.documentElement.classList.toggle('dark', this.mode === 'dark');
    },

    init() {
        if (this.mode === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            this.mode = 'dark';
            document.documentElement.classList.add('dark');
        }
    }
});

// ============================================
// APEXCHARTS GLOBAL DEFAULTS
// ============================================
(function setupApexDefaults() {
    if (typeof window.ApexCharts === 'undefined') return;

    // Ensure Apex global namespace exists (set by ApexCharts internals)
    // Guard against the case where Apex is not yet available
    if (typeof window.Apex === 'undefined') {
        window.Apex = {};
    }

    window.Apex.chart = {
        fontFamily: 'Inter, system-ui, sans-serif',
        foreColor: '#64748b',
        toolbar: { show: false },
        animations: {
            enabled: true,
            easing: 'easeinout',
            speed: 800,
            animateGradually: {
                enabled: true,
                delay: 150
            },
            dynamicAnimation: {
                enabled: true,
                speed: 350
            }
        }
    };

    // Also set the globals via ApexCharts.exec for compatibility
    try {
        if (typeof ApexCharts !== 'undefined' && ApexCharts.exec) {
            // Fallback: if Apex global approach fails, set per-chart defaults
        }
    } catch (e) { /* silent */ }
})();

// ============================================
// GLOBAL APEXCHARTS AUTO-RESIZE
// ============================================
let __chartResizeTimeout;
window.addEventListener('resize', () => {
    clearTimeout(__chartResizeTimeout);
    __chartResizeTimeout = setTimeout(() => {
        if (typeof window.ApexCharts === 'undefined') return;
        document.querySelectorAll('.apexcharts-canvas').forEach(canvas => {
            const parent = canvas.parentElement;
            const chart = parent ? window.ApexCharts.getChartByID(parent.id) : null;
            if (chart) {
                try { chart.updateOptions({}, false, false); } catch (e) { /* silent */ }
            }
        });
    }, 250);
});

// ============================================
// SWEETALERT2 GLOBAL CONFIG
// ============================================
import Swal from 'sweetalert2';
window.Swal = Swal;

// Initialize Alpine
Alpine.start();

// ============================================
// RIPPLE EFFECT DIRECTIVE
// ============================================
document.addEventListener('alpine:init', () => {
    Alpine.directive('ripple', (el) => {
        el.addEventListener('click', (e) => {
            const ripple = document.createElement('span');
            const rect = el.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;

            ripple.style.cssText = `
                position: absolute;
                width: ${size}px;
                height: ${size}px;
                left: ${x}px;
                top: ${y}px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.3);
                transform: scale(0);
                animation: ripple 0.6s linear;
                pointer-events: none;
            `;

            el.style.position = el.style.position || 'relative';
            el.style.overflow = 'hidden';
            el.appendChild(ripple);

            ripple.addEventListener('animationend', () => ripple.remove());
        });
    });
});

// Add ripple keyframe
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple {
        to { transform: scale(4); opacity: 0; }
    }
`;
document.head.appendChild(style);
