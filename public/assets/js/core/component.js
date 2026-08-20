/**
 * Fulala Component — Reusable UI component system
 * 
 * Matt Pocock pattern: Components are functions that return elements.
 * No classes, no inheritance. Composition over hierarchy.
 * 
 * @module Fulala.Component
 */
window.Fulala = window.Fulala || {};

Fulala.Component = (function($) {
    'use strict';

    /** @type {Map<string, Function>} */
    const registry = new Map();

    // ── Component Definition ─────────────────────────────────

    /**
     * Define a component
     * @param {string} name
     * @param {(props: object, state: object) => string} renderFn
     */
    function define(name, renderFn) {
        registry.set(name, renderFn);
    }

    /**
     * Render a component to HTML string
     * @param {string} name
     * @param {object} [props]
     * @param {object} [state]
     * @returns {string}
     */
    function render(name, props = {}, state = {}) {
        const fn = registry.get(name);
        if (!fn) return `<!-- Component "${name}" not found -->`;
        return fn(props, state);
    }

    /**
     * Mount a component into a DOM element
     * @param {string} name
     * @param {string|Element|jQuery} target
     * @param {object} [props]
     * @param {object} [state]
     */
    function mount(name, target, props = {}, state = {}) {
        const html = render(name, props, state);
        $(target).html(html);
        return $(target);
    }

    // ── Built-in Components ──────────────────────────────────

    /**
     * Card component
     * @param {{ title?: string, subtitle?: string, body?: string, actions?: string }} props
     */
    define('card', (props) => `
        <article class="card">
            ${props.title ? `<header class="card-header"><h3>${props.title}</h3></header>` : ''}
            ${props.subtitle ? `<p class="card-subtitle">${props.subtitle}</p>` : ''}
            ${props.body ? `<div class="card-body">${props.body}</div>` : ''}
            ${props.actions ? `<footer class="card-actions">${props.actions}</footer>` : ''}
        </article>
    `);

    /**
     * Modal component
     * @param {{ title: string, body: string, onClose?: string }} props
     */
    define('modal', (props) => `
        <div class="modal-overlay" data-component="modal">
            <div class="modal-dialog" role="dialog" aria-modal="true">
                <header class="modal-header">
                    <h3>${props.title}</h3>
                    <button class="modal-close" data-action="close-modal" aria-label="Close">×</button>
                </header>
                <div class="modal-body">${props.body}</div>
                ${props.footer ? `<footer class="modal-footer">${props.footer}</footer>` : ''}
            </div>
        </div>
    `);

    /**
     * Toast notification
     * @param {{ type: 'info'|'success'|'warning'|'error', message: string, duration?: number }} props
     */
    define('toast', (props) => `
        <div class="toast toast-${props.type}" role="alert">
            <span class="toast-message">${props.message}</span>
            <button class="toast-close" aria-label="Dismiss">×</button>
        </div>
    `);

    /**
     * Data-synced menu item
     * @param {{ id: number, label: string, url: string, icon?: string, children?: array, active?: boolean }} props
     */
    define('menu-item', (props) => `
        <li class="menu-item ${props.children?.length ? 'has-children' : ''} ${props.active ? 'active' : ''}" 
            data-id="${props.id}" data-sync-item>
            <a href="${props.url || '#'}">
                ${props.icon ? `<span class="menu-icon">${props.icon}</span>` : ''}
                <span class="menu-label">${props.label}</span>
            </a>
            ${props.children?.length ? `
                <ul class="menu-submenu">
                    ${props.children.map(child => render('menu-item', child)).join('')}
                </ul>
            ` : ''}
        </li>
    `);

    /**
     * Canvas element wrapper
     * @param {{ id: number, type: string, content: string, x: number, y: number, width: number, height: number, zIndex: number, selected?: boolean }} props
     */
    define('canvas-element', (props) => `
        <div class="canvas-element ${props.selected ? 'selected' : ''}" 
             data-id="${props.id}" 
             data-type="${props.type}"
             style="position:absolute;left:${props.x}px;top:${props.y}px;width:${props.width}px;height:${props.height}px;z-index:${props.zIndex}">
            <div class="element-content">${props.content}</div>
        </div>
    `);

    /**
     * Empty state placeholder
     * @param {{ icon?: string, title: string, description?: string, action?: string }} props
     */
    define('empty-state', (props) => `
        <div class="empty-state">
            ${props.icon ? `<div class="empty-icon">${props.icon}</div>` : ''}
            <h3>${props.title}</h3>
            ${props.description ? `<p>${props.description}</p>` : ''}
            ${props.action ? `<div class="empty-action">${props.action}</div>` : ''}
        </div>
    `);

    /**
     * Loading skeleton
     * @param {{ lines?: number }} props
     */
    define('skeleton', (props = {}) => {
        const lines = props.lines || 3;
        return `<div class="skeleton">${'<div class="skeleton-line"></div>'.repeat(lines)}</div>`;
    });

    // ── Public API ──────────────────────────────────────────

    return {
        define,
        render,
        mount,
    };
})(jQuery);
