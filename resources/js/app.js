import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import persist from '@alpinejs/persist';
import TomSelect from 'tom-select';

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
    expandFor() {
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

/**
 * Global Select2-style searchable dropdown enhancer (Tom Select).
 * Automatically upgrades every <select> in the app, including dynamic Alpine x-for rows,
 * using dropdownParent: 'body' so dropdowns inside overflow-x-auto tables are never clipped.
 */
function initSearchableSelect(select) {
    if (!select || select.tagName !== 'SELECT') return;
    if (select.dataset.noSelect2 !== undefined || select.tomselect) return;
    if (select.closest('.ts-wrapper')) return;

    let syncingFromTomSelect = false;

    const ts = new TomSelect(select, {
        plugins: ['dropdown_input'],
        dropdownParent: 'body',
        allowEmptyOption: true,
        maxOptions: 500,
        searchField: ['text'],
        sortField: false,
        onChange(value) {
            syncingFromTomSelect = true;
            select.value = value;
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
            syncingFromTomSelect = false;
        },
    });

    // Keep Tom Select synced if Alpine or custom scripts update select.value programmatically.
    select.addEventListener('change', () => {
        if (syncingFromTomSelect) return;
        if (ts.getValue() !== select.value) {
            ts.setValue(select.value, true);
        }
    });
}

function enhanceAllSelects(root = document) {
    root.querySelectorAll('select:not([data-no-select2])').forEach(initSearchableSelect);
}

window.Alpine = Alpine;
Alpine.start();

// Wait a frame after Alpine.start() so x-for <option> elements finish rendering before Tom Select reads them.
requestAnimationFrame(() => {
    enhanceAllSelects(document);

    const observer = new MutationObserver((mutations) => {
        let needsScan = false;
        for (const m of mutations) {
            for (const node of m.addedNodes) {
                if (node.nodeType === 1 && (node.tagName === 'SELECT' || node.querySelector?.('select'))) {
                    needsScan = true;
                    break;
                }
            }
            if (needsScan) break;
        }
        if (needsScan) {
            requestAnimationFrame(() => enhanceAllSelects(document));
        }
    });

    observer.observe(document.body, { childList: true, subtree: true });
});
