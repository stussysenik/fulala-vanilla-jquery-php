/**
 * Fulala Router — Client-side routing & view management
 * 
 * Handles SPA-like navigation without a framework.
 * Syncs with server state, updates the visual canvas context.
 * 
 * @module Fulala.Router
 */
window.Fulala = window.Fulala || {};

Fulala.Router = (function($) {
    'use strict';

    /** @type {string} */
    let currentRoute = window.location.pathname;
    
    /** @type {Map<string, Function>} */
    const routeHandlers = new Map();
    
    /** @type {Set<Function>} */
    const beforeHooks = new Set();
    const afterHooks = new Set();

    // ── Route Registration ──────────────────────────────────

    /**
     * @param {string} pattern - Route pattern like '/canvas/:id'
     * @param {Function} handler
     */
    function on(pattern, handler) {
        routeHandlers.set(pattern, handler);
    }

    /**
     * @param {Function} hook - () => boolean | void (return false to cancel)
     */
    function before(hook) { beforeHooks.add(hook); }
    function after(hook) { afterHooks.add(hook); }

    // ── Navigation ──────────────────────────────────────────

    /**
     * Navigate to a route
     * @param {string} path
     * @param {boolean} [push=true] - Whether to push to history
     */
    function navigate(path, push = true) {
        // Run before hooks
        for (const hook of beforeHooks) {
            if (hook(currentRoute, path) === false) return;
        }

        if (push) {
            history.pushState({ path }, '', path);
        }

        const from = currentRoute;
        currentRoute = path;

        // Match and execute
        const match = matchRoute(path);
        if (match) {
            match.handler(match.params);
        } else {
            // Fallback to server
            window.location.href = path;
            return;
        }

        // Run after hooks
        afterHooks.forEach(hook => hook(from, path));
    }

    /**
     * @param {string} path
     * @returns {{ handler: Function, params: object } | null}
     */
    function matchRoute(path) {
        for (const [pattern, handler] of routeHandlers) {
            const params = matchPattern(pattern, path);
            if (params !== null) {
                return { handler, params };
            }
        }
        return null;
    }

    /**
     * @param {string} pattern
     * @param {string} path
     * @returns {object | null}
     */
    function matchPattern(pattern, path) {
        // Convert pattern to regex
        const paramNames = [];
        const regexStr = pattern.replace(/:(\w+)/g, (_, name) => {
            paramNames.push(name);
            return '([^/]+)';
        });
        
        const regex = new RegExp('^' + regexStr + '$');
        const match = path.match(regex);
        
        if (!match) return null;
        
        const params = {};
        paramNames.forEach((name, i) => {
            params[name] = match[i + 1];
        });
        return params;
    }

    // ── Event Listeners ─────────────────────────────────────

    // Handle browser back/forward
    window.addEventListener('popstate', (e) => {
        const path = e.state?.path || window.location.pathname;
        navigate(path, false);
    });

    // Intercept link clicks
    $(document).on('click', 'a[href^="/"]', function(e) {
        const href = $(this).attr('href');
        if (href && !$(this).is('[data-external]') && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            navigate(href);
        }
    });

    // ── Initialization ──────────────────────────────────────

    function init() {
        // Set initial route
        currentRoute = window.location.pathname;
    }

    // ── Public API ──────────────────────────────────────────

    return {
        on,
        before,
        after,
        navigate,
        get current() { return currentRoute; },
        init,
    };
})(jQuery);
