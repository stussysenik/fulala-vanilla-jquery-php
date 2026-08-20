/**
 * Canvas list site module
 * 
 * @module Fulala.Sites.Canvas
 */
window.Fulala = window.Fulala || {};
Fulala.Sites = Fulala.Sites || {};

Fulala.Sites.Canvas = (function($) {
    'use strict';

    function init() {
        // New canvas button (both toolbar and empty state)
        $(document).on('click', '[data-action="create-canvas"]', createCanvas);
        
        // Delete canvas
        $(document).on('click', '[data-action="delete-canvas"]', function(e) {
            e.stopPropagation();
            const id = $(this).data('id');
            deleteCanvas(id);
        });

        // Keyboard shortcut: 'n' for new canvas
        $(document).on('keydown', function(e) {
            if (e.key === 'n' && !$('input, textarea').is(':focus')) {
                createCanvas();
            }
        });
    }

    async function createCanvas() {
        const title = prompt('Canvas title:', 'Untitled Canvas');
        if (!title) return;

        Fulala.Toast.show('Creating...', 'info');
        
        // Create page first
        const result = await Fulala.API.post('/api/canvas/pages', { title });
        
        if (result.ok) {
            Fulala.Toast.show('Canvas created!', 'success');
            Fulala.Router.navigate('/canvas/' + result.data.id);
        } else {
            Fulala.Toast.show('Failed: ' + result.error, 'error');
        }
    }

    async function deleteCanvas(id) {
        if (!confirm('Delete this canvas permanently?')) return;
        
        const result = await Fulala.API.delete('/api/canvas/' + id);
        if (result.ok) {
            Fulala.Toast.show('Deleted', 'success');
            $(`.canvas-card[data-id="${id}"]`).fadeOut(300, function() { $(this).remove(); });
        } else {
            Fulala.Toast.show('Delete failed', 'error');
        }
    }

    return { init };
})(jQuery);
