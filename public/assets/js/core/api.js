/**
 * Fulala API — Typed HTTP client wrapper
 * 
 * Matt Pocock pattern: Discriminated union responses
 * Every API call returns { ok: true, data: T } | { ok: false, error: string }
 * 
 * @module Fulala.API
 */
window.Fulala = window.Fulala || {};

Fulala.API = (function($) {
    'use strict';

    const BASE = '';
    
    /**
     * @typedef {Object} ApiResponse
     * @property {boolean} ok
     * @property {any} [data]
     * @property {string} [error]
     */

    /**
     * Core request method with CSRF + error handling
     * @param {string} method
     * @param {string} url
     * @param {object} [body]
     * @returns {Promise<ApiResponse>}
     */
    async function request(method, url, body) {
        const options = {
            method: method.toUpperCase(),
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        };

        // CSRF token from meta or cookie
        const csrfToken = $('meta[name="csrf-token"]').attr('content') || 
                          getCookie('csrf_token');
        if (csrfToken) {
            options.headers['X-CSRF-Token'] = csrfToken;
        }

        if (body) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        try {
            const response = await fetch(BASE + url, options);
            const data = await response.json();
            
            if (!response.ok) {
                return { ok: false, error: data.error || `HTTP ${response.status}` };
            }
            
            return { ok: true, data };
        } catch (err) {
            return { ok: false, error: err.message || 'Network error' };
        }
    }

    function getCookie(name) {
        const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return match ? match[2] : null;
    }

    /** @type {Fulala.API} */
    return {
        get: (url) => request('GET', url),
        post: (url, body) => request('POST', url, body),
        put: (url, body) => request('PUT', url, body),
        delete: (url) => request('DELETE', url),
    };
})(jQuery);
