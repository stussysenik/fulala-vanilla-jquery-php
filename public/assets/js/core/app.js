/**
 * Fulala App — Bootstrap & orchestration
 * 
 * Initializes all core systems and wires them together.
 * This is the entry point that makes everything work.
 * 
 * @module Fulala.App
 */
window.Fulala = window.Fulala || {};

(function($) {
    'use strict';

    const App = {
        initialized: false,
        
        /**
         * Initialize the entire application
         */
        init() {
            if (this.initialized) return;
            this.initialized = true;

            // Initialize core systems
            Fulala.Router.init();
            Fulala.Menu.init('#main-menu', {
                pollInterval: 30000,  // Re-sync menu every 30s
                editable: true,       // Allow drag-and-drop menu ordering
            });

            // Register routes
            Fulala.Router.on('/', () => {
                // Dashboard is server-rendered, but we can enhance it
                Fulala.State.set('page', Fulala.State.success({ name: 'dashboard' }));
            });

            Fulala.Router.on('/canvas', () => {
                Fulala.State.set('page', Fulala.State.success({ name: 'canvas-list' }));
            });

            Fulala.Router.on('/canvas/:id', (params) => {
                Fulala.State.set('page', Fulala.State.success({ name: 'canvas-editor', id: params.id }));
            });

            Fulala.Router.on('/blog', () => {
                Fulala.State.set('page', Fulala.State.success({ name: 'blog' }));
            });

            Fulala.Router.on('/wiki', () => {
                Fulala.State.set('page', Fulala.State.success({ name: 'wiki' }));
            });

            Fulala.Router.on('/forum', () => {
                Fulala.State.set('page', Fulala.State.success({ name: 'forum' }));
            });

            // Global event handlers
            this.bindGlobalEvents();

            // Register page-specific init if available
            if (typeof Fulala.Sites === 'object') {
                const page = window.location.pathname.split('/')[1] || 'dashboard';
                const initFn = Fulala.Sites[this.toCamelCase(page) + 'Init'];
                if (typeof initFn === 'function') {
                    initFn();
                }
            }

            // Console easter egg
            console.log(
                '%c🏗️ Fulala Platform %clean stack, no bloat',
                'font-size:16px;font-weight:bold;color:#e06c75',
                'color:#98c379'
            );
            console.log('%c' + 'PHP + SQLite + jQuery + Matt Pocock patterns', 'color:#61afef;font-style:italic');
        },

        /**
         * Global event bindings
         */
        bindGlobalEvents() {
            // Handle data-action buttons globally
            $(document).on('click', '[data-action]', function(e) {
                const action = $(this).data('action');
                const id = $(this).data('id');
                App.handleAction(action, id, e);
            });

            // Keyboard shortcuts
            $(document).on('keydown', function(e) {
                // Ctrl+S to save canvas
                if (e.ctrlKey && e.key === 's') {
                    e.preventDefault();
                    App.handleAction('save-canvas');
                }
                // Ctrl+Z / Ctrl+Y for undo/redo
                if (e.ctrlKey && e.key === 'z') {
                    e.preventDefault();
                    App.handleAction('undo');
                }
                if (e.ctrlKey && e.key === 'y') {
                    e.preventDefault();
                    App.handleAction('redo');
                }
                // Tool shortcuts
                if (!e.ctrlKey && !e.metaKey && !$('input, textarea').is(':focus')) {
                    const toolMap = { v: 'select', t: 'text', s: 'shape', i: 'image', l: 'link' };
                    if (toolMap[e.key]) {
                        $(`.tool-btn[data-tool="${toolMap[e.key]}"]`).trigger('click');
                    }
                    if (e.key === 'Delete' || e.key === 'Backspace') {
                        const $selected = $('.canvas-element.selected');
                        if ($selected.length) {
                            App.handleAction('delete-selected');
                        }
                    }
                }
            });
        },

        /**
         * Handle global actions
         */
        handleAction(action, id, event) {
            switch (action) {
                case 'create-canvas':
                    App.createCanvas();
                    break;
                case 'delete-canvas':
                    App.deleteCanvas(id);
                    break;
                case 'save-canvas':
                    if (typeof Fulala.CanvasEditor !== 'undefined') {
                        Fulala.CanvasEditor.save();
                    }
                    break;
                case 'close-modal':
                    $(event.target).closest('.modal-overlay').remove();
                    break;
                default:
                    // Delegate to site-specific handler
                    if (typeof Fulala.Sites === 'object' && Fulala.Sites.handleAction) {
                        Fulala.Sites.handleAction(action, id, event);
                    }
            }
        },

        /**
         * Create a new canvas page
         */
        async createCanvas() {
            const title = prompt('Canvas title:', 'Untitled');
            if (!title) return;
            
            const result = await Fulala.API.post('/api/canvas/save', {
                page_id: 0,
                state: { title, elements: [] },
            });
            
            if (result.ok) {
                Fulala.Toast.show('Canvas created!', 'success');
                Fulala.Router.navigate('/canvas/' + result.data.id);
            } else {
                Fulala.Toast.show('Failed to create canvas', 'error');
            }
        },

        /**
         * Delete a canvas page
         */
        async deleteCanvas(id) {
            if (!confirm('Delete this canvas? This cannot be undone.')) return;
            
            const result = await Fulala.API.delete('/api/canvas/' + id);
            if (result.ok) {
                Fulala.Toast.show('Canvas deleted', 'success');
                $(`.canvas-card[data-id="${id}"]`).fadeOut(300, function() { $(this).remove(); });
            } else {
                Fulala.Toast.show('Failed to delete canvas', 'error');
            }
        },

        /**
         * Utility: Convert kebab-case to camelCase
         */
        toCamelCase(str) {
            return str.replace(/-([a-z])/g, (_, c) => c.toUpperCase());
        }
    };

    // Expose
    Fulala.App = App;

    // Auto-init on DOM ready
    $(() => App.init());

})(jQuery);
