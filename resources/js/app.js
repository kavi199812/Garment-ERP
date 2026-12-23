import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import persist from '@alpinejs/persist';

Alpine.plugin(collapse);
Alpine.plugin(persist);

/**
 * Admin shell state: desktop sidebar collapse (persisted) + mobile off-canvas drawer.
 */
Alpine.data('adminLayout', () => ({
    collapsed: Alpine.$persist(false).as('erp.sidebar.collapsed'),
    mobileOpen: false,

    toggleSidebar() {
        if (window.matchMedia('(min-width: 1024px)').matches) {
            this.collapsed = !this.collapsed;
        } else {
            this.mobileOpen = !this.mobileOpen;
        }
    },

    /** Called when a group header is clicked while the rail is collapsed: expand first. */
    expandFor(group) {
        if (this.collapsed) {
            this.collapsed = false;
            return true;
        }
        return false;
    },
}));

/**
 * Sidebar group (accordion). Open state is persisted per group; active groups always open.
 */
Alpine.data('navGroup', (key, active = false) => ({
    open: Alpine.$persist(active).as(`erp.nav.${key}`),

    init() {
        if (active) this.open = true;
    },

    toggle() {
        if (this.expandFor()) {
            this.open = true;
            return;
        }
        this.open = !this.open;
    },
}));

window.Alpine = Alpine;
Alpine.start();
