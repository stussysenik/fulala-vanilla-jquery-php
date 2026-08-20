/**
 * Dashboard site module
 * Enhances the server-rendered dashboard with client interactivity
 * 
 * @module Fulala.Sites.Dashboard
 */
window.Fulala = window.Fulala || {};
Fulala.Sites = Fulala.Sites || {};

Fulala.Sites.Dashboard = (function($) {
    'use strict';

    function init() {
        // Animate stat numbers
        $('[data-count]').each(function() {
            const $this = $(this);
            const target = parseInt($this.data('count')) || 0;
            animateNumber($this, 0, target, 1000);
        });

        // Site card hover effects
        $('.site-card').on('mouseenter', function() {
            $(this).addClass('hover');
        }).on('mouseleave', function() {
            $(this).removeClass('hover');
        });

        // Live sync counter
        Fulala.State.subscribe('sync-pending', (count) => {
            $('[data-count="sync"]').text(count);
        });

        // Canvas item keyboard navigation
        $('.canvas-list').on('keydown', '.canvas-item', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                window.location.href = $(this).attr('href');
            }
        });
    }

    /**
     * Animate a number from start to end
     */
    function animateNumber($el, start, end, duration) {
        const startTime = performance.now();
        
        function update(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3); // ease-out cubic
            const current = Math.round(start + (end - start) * eased);
            $el.text(current);
            
            if (progress < 1) {
                requestAnimationFrame(update);
            }
        }
        
        requestAnimationFrame(update);
    }

    return { init };
})(jQuery);
