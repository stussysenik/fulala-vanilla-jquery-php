/**
 * Fulala State — Centralized state management with discriminated unions
 * 
 * Matt Pocock pattern: { status: 'idle' | 'loading' | 'success' | 'error', data?, error? }
 * No anys. Every state transition is explicit.
 * 
 * @module Fulala.State
 */
window.Fulala = window.Fulala || {};

Fulala.State = (function($) {
    'use strict';

    // ── Internal Store ──────────────────────────────────────
    const listeners = new Map();  // key -> Set<callback>
    const store = new Map();      // key -> value

    // ── Types (documented as JSDoc for Matt Pocock strictness) ──

    /**
     * @template T
     * @typedef {Object} RemoteData
     * @property {'idle'} status
     * @property {null} data
     * @property {null} error
     */

    /**
     * @template T
     * @typedef {Object} RemoteLoading
     * @property {'loading'} status
     * @property {null} data
     * @property {null} error
     */

    /**
     * @template T
     * @typedef {Object} RemoteSuccess
     * @property {'success'} status
     * @property {T} data
     * @property {null} error
     */

    /**
     * @template T
     * @typedef {Object} RemoteError
     * @property {'error'} status
     * @property {null} data
     * @property {string} error
     */

    /**
     * @template T
     * @typedef {RemoteData<T> | RemoteLoading<T> | RemoteSuccess<T> | RemoteError<T>} RemoteState
     */

    // ── Factory Functions ───────────────────────────────────

    /** @template T @returns {RemoteData<T>} */
    function idle() { return { status: 'idle', data: null, error: null }; }

    /** @template T @returns {RemoteLoading<T>} */
    function loading() { return { status: 'loading', data: null, error: null }; }

    /** @template T @param {T} data @returns {RemoteSuccess<T>} */
    function success(data) { return { status: 'success', data, error: null }; }

    /** @template T @param {string} error @returns {RemoteError<T>} */
    function error(error) { return { status: 'error', data: null, error }; }

    // ── Core Store API ──────────────────────────────────────

    /**
     * @param {string} key
     * @param {any} value
     */
    function set(key, value) {
        store.set(key, value);
        notify(key);
    }

    /**
     * @param {string} key
     * @param {any} [defaultValue]
     * @returns {any}
     */
    function get(key, defaultValue) {
        return store.has(key) ? store.get(key) : defaultValue;
    }

    /**
     * @param {string} key
     * @param {(value: any) => void} callback
     * @returns {() => void} unsubscribe function
     */
    function subscribe(key, callback) {
        if (!listeners.has(key)) {
            listeners.set(key, new Set());
        }
        listeners.get(key).add(callback);
        
        // Return unsubscribe
        return () => {
            listeners.get(key)?.delete(callback);
        };
    }

    /**
     * @param {string} key
     * @param {(current: any) => any} updater
     */
    function update(key, updater) {
        const current = get(key);
        const next = updater(current);
        set(key, next);
    }

    // ── Helpers ─────────────────────────────────────────────

    function notify(key) {
        const value = store.get(key);
        listeners.get(key)?.forEach(cb => cb(value));
    }

    /**
     * Derive a new state from existing state
     * @param {string} derivedKey
     * @param {string[]} sourceKeys
     * @param {(values: any[]) => any} compute
     */
    function derive(derivedKey, sourceKeys, compute) {
        function recompute() {
            const values = sourceKeys.map(k => get(k));
            set(derivedKey, compute(values));
        }
        sourceKeys.forEach(k => subscribe(k, recompute));
        recompute();
    }

    /**
     * Async fetch with automatic state management
     * @template T
     * @param {string} key
     * @param {() => Promise<T>} fetcher
     * @returns {Promise<void>}
     */
    async function fetchInto(key, fetcher) {
        set(key, loading());
        try {
            const result = await fetcher();
            if (result && result.ok === false) {
                set(key, error(result.error));
            } else {
                set(key, success(result));
            }
        } catch (err) {
            set(key, error(err.message));
        }
    }

    // ── Public API ──────────────────────────────────────────

    return {
        // Factories
        idle, loading, success, error,
        // Core
        set, get, subscribe, update,
        // Advanced
        derive, fetchInto,
    };
})(jQuery);
