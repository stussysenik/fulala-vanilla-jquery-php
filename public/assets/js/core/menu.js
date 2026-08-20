/**
 * Fulala Menu — Data-synced menu system
 * 
 * Menus are NOT hardcoded in HTML. They're fetched from the server
 * and kept in sync with the central state. When menu data changes
 * (via admin, drag-and-drop reorder, role changes), every connected
 * client updates automatically.
 * 
 * @module Fulala.Menu
 */
window.Fulala = window.Fulala || {};

Fulala.Menu = (function($) {
    'use strict';

    /** @type {JQuery<HTMLElement>} */
    let $menu;

    /** @type {number|null} */
    let syncInterval = null;

    /** @type {string|null} */
    let syncEndpoint = null;

    // ── Initialization ──────────────────────────────────────

    /**
     * Initialize the data-synced menu
     * @param {string|JQuery} selector - The menu container element
     * @param {object} [options]
     * @param {number} [options.pollInterval=30000] - How often to re-sync (ms)
     * @param {boolean} [options.editable=false] - Allow drag-and-drop reordering
     */
    function init(selector, options = {}) {
        $menu = $(selector);
        if (!$menu.length) return;

        syncEndpoint = $menu.data('sync') || '/api/menu';
        const pollInterval = options.pollInterval || 30000;
        const editable = options.editable || false;

        // Initial load
        load();

        // Periodic sync
        syncInterval = setInterval(load, pollInterval);

        // Listen for state changes from other parts of the app
        Fulala.State.subscribe('menu', render);

        // Setup editable behavior
        if (editable) {
            setupDragDrop();
        }

        // Highlight current page
        highlightCurrent();
    }

    // ── Data Loading ────────────────────────────────────────

    /**
     * Fetch menu from server and update state
     * @returns {Promise<void>}
     */
    async function load() {
        const result = await Fulala.API.get(syncEndpoint);
        
        if (result.ok) {
            Fulala.State.set('menu', Fulala.State.success(result.data.menu));
        } else {
            Fulala.State.set('menu', Fulala.State.error(result.error));
        }
    }

    // ── Rendering ───────────────────────────────────────────

    /**
     * Render menu from state
     * @param {any} state
     */
    function render(state) {
        if (!state || state.status !== 'success') {
            $menu.html('<ul><li class="menu-error">Failed to load menu</li></ul>');
            return;
        }

        const items = state.data;
        if (!items || items.length === 0) {
            $menu.html('<ul><li class="menu-empty">No menu items</li></ul>');
            return;
        }

        const html = renderItems(items);
        $menu.html(`<ul class="menu-root">${html}</ul>`);
        
        // Re-bind events
        bindEvents();
        highlightCurrent();
    }

    /**
     * Recursively render menu items
     * @param {Array} items
     * @param {number} depth
     * @returns {string}
     */
    function renderItems(items, depth = 0) {
        return items.map(item => {
            const hasChildren = item.children && item.children.length > 0;
            const classes = [
                'menu-item',
                hasChildren ? 'has-children' : '',
                item.active ? '' : 'inactive',
            ].filter(Boolean).join(' ');

            return `
                <li class="${classes}" data-id="${item.id}" data-sort="${item.sort_order || 0}">
                    <a href="${item.url || '#'}" ${item.active ? '' : 'aria-disabled="true"'}>
                        ${item.icon ? `<span class="menu-icon">${item.icon}</span>` : ''}
                        <span class="menu-label">${item.label}</span>
                        ${hasChildren ? '<span class="menu-arrow">▾</span>' : ''}
                    </a>
                    ${hasChildren ? `
                        <ul class="menu-submenu" data-depth="${depth + 1}">
                            ${renderItems(item.children, depth + 1)}
                        </ul>
                    ` : ''}
                </li>
            `;
        }).join('');
    }

    // ── Events ──────────────────────────────────────────────

    function bindEvents() {
        // Submenu toggle
        $menu.off('click.menu').on('click.menu', '.has-children > a', function(e) {
            e.preventDefault();
            const $li = $(this).parent();
            $li.toggleClass('expanded');
            $li.find('> .menu-submenu').slideToggle(150);
        });

        // Sync indicator on hover
        $menu.on('mouseenter', '[data-id]', function() {
            const $el = $(this);
            $el.attr('title', `ID: ${$el.data('id')} | Sort: ${$el.data('sort')}`);
        });
    }

    // ── Current Page Highlight ──────────────────────────────

    function highlightCurrent() {
        const currentPath = window.location.pathname;
        $menu.find('.menu-item').removeClass('current');
        $menu.find('a').each(function() {
            const href = $(this).attr('href');
            if (href === currentPath || (currentPath !== '/' && href !== '/' && currentPath.startsWith(href))) {
                $(this).closest('.menu-item').addClass('current');
            }
        });
    }

    // ── Drag & Drop Reordering ──────────────────────────────

    function setupDragDrop() {
        let $dragging = null;

        $menu.on('mousedown', '.menu-item > a', function(e) {
            if (e.button !== 0) return;
            $dragging = $(this).closest('.menu-item');
            $dragging.addClass('dragging');
            e.preventDefault();
        });

        $menu.on('mousemove', function(e) {
            if (!$dragging) return;
            // Visual feedback handled by CSS .dragging
        });

        $menu.on('mouseup', function(e) {
            if (!$dragging) return;
            
            const $target = $(e.target).closest('.menu-item');
            if ($target.length && !$target.is($dragging)) {
                // Reorder: move $dragging before $target
                const $parent = $target.parent();
                const targetIndex = $target.index();
                const dragIndex = $dragging.index();
                
                if (dragIndex < targetIndex) {
                    $target.after($dragging);
                } else {
                    $target.before($dragging);
                }
                
                // Sync new order to server
                saveOrder($parent);
            }
            
            $dragging.removeClass('dragging');
            $dragging = null;
        });
    }

    /**
     * Save the current menu order to the server
     * @param {JQuery} $container
     */
    async function saveOrder($container) {
        const items = [];
        $container.children('.menu-item').each(function(index) {
            items.push({
                id: $(this).data('id'),
                sort_order: index,
                parent_id: $container.closest('.menu-item').data('id') || null,
                active: !$(this).hasClass('inactive'),
            });
        });

        const result = await Fulala.API.put('/api/menu', { items });
        if (result.ok) {
            Fulala.Toast.show('Menu order saved', 'success');
        } else {
            Fulala.Toast.show('Failed to save menu order', 'error');
            load(); // Revert
        }
    }

    // ── Public API ──────────────────────────────────────────

    return {
        init,
        load,
        refresh: load,
        destroy: () => { if (syncInterval) clearInterval(syncInterval); },
    };
})(jQuery);
