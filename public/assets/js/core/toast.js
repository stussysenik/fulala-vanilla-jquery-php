/**
 * Fulala Toast — Global notification system
 * 
 * @module Fulala.Toast
 */
window.Fulala = window.Fulala || {};

Fulala.Toast = (function($) {
    'use strict';

    /** @type {JQuery<HTMLElement>} */
    let $container;

    /**
     * Show a toast notification
     * @param {string} message
     * @param {'info'|'success'|'warning'|'error'} [type='info']
     * @param {number} [duration=4000]
     */
    function show(message, type = 'info', duration = 4000) {
        if (!$container) {
            $container = $('#toast-container');
            if (!$container.length) {
                $container = $('<div id="toast-container" class="toast-container"></div>');
                $('body').append($container);
            }
        }

        const $toast = Fulala.Component.render('toast', { type, message });
        const $el = $($toast);
        
        $container.append($el);
        
        // Animate in
        requestAnimationFrame(() => {
            $el.addClass('toast-enter');
        });

        // Auto-dismiss
        const timeout = setTimeout(() => dismiss($el), duration);
        
        // Pause on hover
        $el.on('mouseenter', () => clearTimeout(timeout));
        
        // Click to dismiss
        $el.on('click', '.toast-close', () => dismiss($el));
    }

    /**
     * Dismiss a specific toast
     * @param {JQuery} $el
     */
    function dismiss($el) {
        $el.addClass('toast-exit');
        setTimeout(() => $el.remove(), 300);
    }

    return { show };
})(jQuery);
