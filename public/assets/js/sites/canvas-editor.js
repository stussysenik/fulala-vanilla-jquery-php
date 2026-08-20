/**
 * Fulala Canvas Editor — The full visual editing surface
 * 
 * Matt Pocock pattern: Every piece of state is a discriminated union.
 * No boolean flags. Every transition is explicit and type-safe via JSDoc.
 * 
 * @module Fulala.CanvasEditor
 */
window.Fulala = window.Fulala || {};

Fulala.CanvasEditor = (function($) {
    'use strict';

    // ── State Types ──────────────────────────────────────────

    /**
     * @typedef {Object} CanvasElement
     * @property {number} id
     * @property {'text'|'shape'|'image'|'link'|'embed'|'code'} type
     * @property {string} content
     * @property {{x:number, y:number}} position
     * @property {{width:number, height:number}} size
     * @property {number} zIndex
     * @property {Record<string,string>} styles
     */

    /**
     * @typedef {Object} EditorState
     * @property {('idle'|'selecting'|'dragging'|'resizing'|'creating'|'editing')} interactionMode
     * @property {CanvasElement[]} elements
     * @property {number[]} selectedIds
     * @property {Set<string>} selectedIdSet
     * @property {number} zoom
     * @property {{x:number, y:number}} pan
     * @property {('select'|'text'|'shape'|'image'|'link')} activeTool
     * @property {boolean} gridVisible
     * @property {boolean} snapEnabled
     * @property {{past: CanvasElement[][], future: CanvasElement[][]}} history
     */

    /** @type {EditorState} */
    const state = {
        interactionMode: 'idle',
        elements: [],
        selectedIds: [],
        selectedIdSet: new Set(),
        zoom: 1,
        pan: { x: 0, y: 0 },
        activeTool: 'select',
        gridVisible: true,
        snapEnabled: true,
        history: { past: [], future: [] },
    };

    /** @type {number|null} */
    let autosaveTimer = null;

    /** @type {string|number|null} */
    let pageId = null;

    // ── DOM References ───────────────────────────────────────
    let $editor, $surface, $container, $selectionBox, $layersList, $propertiesForm, $propertiesEmpty;

    // ── Initialization ──────────────────────────────────────

    function init() {
        $editor = $('#canvas-editor');
        if (!$editor.length) return;

        pageId = $editor.data('page-id');
        $surface = $('#canvas-surface');
        $container = $('#canvas-container');
        $selectionBox = $('#selection-box');
        $layersList = $('#layers-list');
        $propertiesForm = $('#properties-form');
        $propertiesEmpty = $('#properties-empty');

        // Load current state from server
        loadState();

        // Bind all events
        bindToolbarEvents();
        bindCanvasEvents();
        bindPropertyPanelEvents();
        bindKeyboardEvents();

        // Start autosave
        startAutosave();

        // Mark as ready
        Fulala.State.set('canvas-ready', Fulala.State.success(true));
        Fulala.Toast.show('Canvas ready • Autosave on', 'info', 2000);
    }

    // ── State Loading & Syncing ─────────────────────────────

    async function loadState() {
        if (!pageId) return;

        const result = await Fulala.API.get(`/api/canvas/${pageId}/state`);
        
        if (result.ok && result.data.state) {
            const serverState = result.data.state;
            
            if (serverState.elements) {
                state.elements = serverState.elements;
                renderAllElements();
                updateLayersList();
            }
            if (serverState.zoom) {
                state.zoom = serverState.zoom;
                applyZoom();
            }
        }
    }

    /**
     * Save current canvas state to server
     * @param {boolean} [showToast=true]
     */
    async function save(showToast = true) {
        if (!pageId) return;

        updateSyncIndicator('syncing');

        const result = await Fulala.API.post('/api/canvas/save', {
            page_id: parseInt(pageId),
            state: {
                elements: state.elements,
                zoom: state.zoom,
                pan: state.pan,
            },
        });

        if (result.ok) {
            updateSyncIndicator('synced');
            if (showToast) {
                Fulala.Toast.show('Saved ✓', 'success', 1500);
            }
        } else {
            updateSyncIndicator('error');
            if (showToast) {
                Fulala.Toast.show('Save failed: ' + result.error, 'error');
            }
        }
    }

    // ── History (Undo/Redo) ─────────────────────────────────

    function pushHistory() {
        state.history.past.push(JSON.parse(JSON.stringify(state.elements)));
        state.history.future = [];
        if (state.history.past.length > 50) {
            state.history.past.shift();
        }
    }

    function undo() {
        if (state.history.past.length === 0) return;
        state.history.future.push(JSON.parse(JSON.stringify(state.elements)));
        state.elements = state.history.past.pop();
        renderAllElements();
        updateLayersList();
        Fulala.Toast.show('Undo', 'info', 1000);
    }

    function redo() {
        if (state.history.future.length === 0) return;
        state.history.past.push(JSON.parse(JSON.stringify(state.elements)));
        state.elements = state.history.future.pop();
        renderAllElements();
        updateLayersList();
        Fulala.Toast.show('Redo', 'info', 1000);
    }

    // ── Element Management ──────────────────────────────────

    /**
     * @param {CanvasElement} element
     */
    function addElement(element) {
        pushHistory();
        element.id = element.id || Date.now();
        state.elements.push(element);
        renderElement(element);
        updateLayersList();
        scheduleAutosave();
    }

    /**
     * @param {number} id
     */
    function removeElement(id) {
        pushHistory();
        state.elements = state.elements.filter(el => el.id !== id);
        $(`.canvas-element[data-id="${id}"]`).remove();
        deselectAll();
        updateLayersList();
        scheduleAutosave();
    }

    /**
     * @param {number} id
     * @param {Partial<CanvasElement>} updates
     */
    function updateElement(id, updates) {
        const index = state.elements.findIndex(el => el.id === id);
        if (index === -1) return;
        
        Object.assign(state.elements[index], updates);
        rerenderElement(state.elements[index]);
        scheduleAutosave();
    }

    // ── Selection ───────────────────────────────────────────

    /**
     * @param {number} id
     * @param {boolean} [multi=false]
     */
    function selectElement(id, multi = false) {
        if (multi) {
            if (state.selectedIdSet.has(id)) {
                state.selectedIds = state.selectedIds.filter(i => i !== id);
                state.selectedIdSet.delete(id);
            } else {
                state.selectedIds.push(id);
                state.selectedIdSet.add(id);
            }
        } else {
            state.selectedIds = [id];
            state.selectedIdSet = new Set([id]);
        }

        updateSelectionVisuals();
        updatePropertiesPanel();
    }

    function deselectAll() {
        state.selectedIds = [];
        state.selectedIdSet = new Set();
        updateSelectionVisuals();
        $propertiesForm.hide();
        $propertiesEmpty.show();
    }

    function updateSelectionVisuals() {
        $('.canvas-element').removeClass('selected');
        state.selectedIds.forEach(id => {
            $(`.canvas-element[data-id="${id}"]`).addClass('selected');
        });

        // Update selection box
        if (state.selectedIds.length === 1) {
            const $el = $(`.canvas-element[data-id="${state.selectedIds[0]}"]`);
            if ($el.length) {
                $selectionBox.css({
                    left: $el.css('left'),
                    top: $el.css('top'),
                    width: $el.outerWidth(),
                    height: $el.outerHeight(),
                }).show();
            }
        } else {
            $selectionBox.hide();
        }

        // Status bar
        $('#status-selection').text(
            state.selectedIds.length === 0 
                ? 'No selection' 
                : `${state.selectedIds.length} selected`
        );
    }

    // ── Rendering ───────────────────────────────────────────

    function renderAllElements() {
        $surface.find('.canvas-element').remove();
        // Sort by z-index
        const sorted = [...state.elements].sort((a, b) => a.zIndex - b.zIndex);
        sorted.forEach(renderElement);
    }

    /**
     * @param {CanvasElement} element
     */
    function renderElement(element) {
        const $existing = $(`.canvas-element[data-id="${element.id}"]`);
        
        const html = Fulala.Component.render('canvas-element', {
            id: element.id,
            type: element.type,
            content: renderContent(element),
            x: element.position.x,
            y: element.position.y,
            width: element.size.width,
            height: element.size.height,
            zIndex: element.zIndex,
            selected: state.selectedIdSet.has(element.id),
        });

        if ($existing.length) {
            $existing.replaceWith(html);
        } else {
            $surface.append(html);
        }
    }

    /**
     * @param {CanvasElement} element
     */
    function rerenderElement(element) {
        renderElement(element);
    }

    /**
     * @param {CanvasElement} element
     * @returns {string}
     */
    function renderContent(element) {
        switch (element.type) {
            case 'text':
                return `<div class="element-text" contenteditable="true">${element.content || 'Type here...'}</div>`;
            case 'shape':
                return `<div class="element-shape" style="width:100%;height:100%;background:${element.styles?.background || '#6366f1'};border-radius:${element.styles?.borderRadius || '8px'}"></div>`;
            case 'image':
                return `<img src="${element.content || 'data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 200 100%22><rect fill=%22%23ddd%22 width=%22200%22 height=%22100%22/><text x=%22100%22 y=%2255%22 text-anchor=%22middle%22 fill=%22%23999%22>Image</text></svg>'}" alt="Canvas image" style="width:100%;height:100%;object-fit:cover">`;
            case 'link':
                return `<div class="element-link"><a href="${element.content}" target="_blank">${element.content}</a></div>`;
            case 'code':
                return `<pre class="element-code"><code>${element.content || '// code here'}</code></pre>`;
            case 'embed':
                return `<div class="element-embed">${element.content}</div>`;
            default:
                return `<div class="element-unknown">Unknown</div>`;
        }
    }

    // ── Layers Panel ────────────────────────────────────────

    function updateLayersList() {
        if (state.elements.length === 0) {
            $layersList.html('<li class="layer-empty">No elements yet</li>');
            return;
        }

        // Sort by z-index descending (top layer first)
        const sorted = [...state.elements].sort((a, b) => b.zIndex - a.zIndex);
        
        $layersList.html(sorted.map(el => `
            <li class="layer-item ${state.selectedIdSet.has(el.id) ? 'selected' : ''}" 
                data-id="${el.id}" data-type="${el.type}">
                <span class="layer-icon">${getLayerIcon(el.type)}</span>
                <span class="layer-name">${el.type} #${el.id}</span>
                <span class="layer-actions">
                    <button data-action="layer-toggle-visibility" data-id="${el.id}" title="Toggle visibility">👁</button>
                    <button data-action="layer-lock" data-id="${el.id}" title="Lock">🔓</button>
                </span>
            </li>
        `).join(''));

        // Bind layer events
        $layersList.off('click').on('click', '.layer-item', function() {
            const id = $(this).data('id');
            selectElement(id, window.event?.shiftKey);
        });
    }

    function getLayerIcon(type) {
        const icons = { text: 'T', shape: '▢', image: '🖼', link: '🔗', code: '{ }', embed: '⬡' };
        return icons[type] || '?';
    }

    // ── Properties Panel ────────────────────────────────────

    function updatePropertiesPanel() {
        if (state.selectedIds.length !== 1) {
            $propertiesForm.hide();
            $propertiesEmpty.show();
            return;
        }

        const id = state.selectedIds[0];
        const element = state.elements.find(el => el.id === id);
        if (!element) return;

        $propertiesEmpty.hide();
        $propertiesForm.show();

        $('#prop-type').text(element.type);
        $('#prop-x').val(element.position.x);
        $('#prop-y').val(element.position.y);
        $('#prop-width').val(element.size.width);
        $('#prop-height').val(element.size.height);
        $('#prop-zindex').val(element.zIndex);
        
        const $contentGroup = $('#prop-content-group');
        const $content = $('#prop-content');
        if (element.type === 'text' || element.type === 'code' || element.type === 'link') {
            $contentGroup.show();
            $content.val(element.content);
        } else {
            $contentGroup.hide();
        }

        // Store current editing id
        $propertiesForm.data('editing-id', id);
    }

    // ── Toolbar Events ──────────────────────────────────────

    function bindToolbarEvents() {
        // Tool selection
        $(document).on('click', '.tool-btn[data-tool]', function() {
            const tool = $(this).data('tool');
            state.activeTool = tool;
            $('.tool-btn').removeClass('removeClass active');
            $(this).addClass('active');
            $('#status-tool').text('Tool: ' + tool.charAt(0).toUpperCase() + tool.slice(1));
            
            // Update cursor
            $surface.css('cursor', tool === 'select' ? 'default' : 'crosshair');
        });

        // Action buttons
        $(document).on('click', '[data-action="undo"]', undo);
        $(document).on('click', '[data-action="redo"]', redo);
        
        $(document).on('click', '[data-action="zoom-in"]', () => setZoom(state.zoom + 0.1));
        $(document).on('click', '[data-action="zoom-out"]', () => setZoom(state.zoom - 0.1));
        $(document).on('click', '[data-action="zoom-fit"]', () => setZoom(1));
        
        $(document).on('click', '[data-action="toggle-grid"]', function() {
            state.gridVisible = !state.gridVisible;
            $surface.toggleClass('show-grid', state.gridVisible);
            $(this).toggleClass('active');
        });

        $(document).on('click', '[data-action="toggle-snap"]', function() {
            state.snapEnabled = !state.snapEnabled;
            $(this).toggleClass('active');
        });

        // Save button
        $(document).on('click', '[data-action="save-canvas"]', () => save());

        // New element creation via toolbar tool
        $(document).on('click', '[data-tool]', function() {
            const tool = $(this).data('tool');
            if (tool !== 'select') {
                state.activeTool = tool;
            }
        });
    }

    // ── Canvas Interaction Events ────────────────────────────

    function bindCanvasEvents() {
        let isDragging = false;
        let isPanning = false;
        let dragStart = { x: 0, y: 0 };
        let elementStart = { x: 0, y: 0 };

        // Mouse down on canvas
        $surface.on('mousedown', function(e) {
            const $target = $(e.target).closest('.canvas-element');

            if (state.activeTool !== 'select' && !$target.length) {
                // Create new element at click position
                createElementAt(e.offsetX, e.offsetY, state.activeTool);
                return;
            }

            if ($target.length) {
                // Select element
                const id = $target.data('id');
                selectElement(id, e.shiftKey);
                
                // Start drag
                isDragging = true;
                dragStart = { x: e.pageX, y: e.pageY };
                const el = state.elements.find(el => el.id === id);
                if (el) elementStart = { ...el.position };
                
                state.interactionMode = 'dragging';
            } else {
                // Clicked empty space — deselect
                deselectAll();
                
                // Start panning (middle mouse or space)
                if (e.button === 1) {
                    isPanning = true;
                    dragStart = { x: e.pageX, y: e.pageY };
                    state.interactionMode = 'dragging';
                }
            }
        });

        // Mouse move
        $(document).on('mousemove', function(e) {
            // Update cursor position in status bar
            const rect = $container[0].getBoundingClientRect();
            const x = Math.round((e.clientX - rect.left - state.pan.x) / state.zoom);
            const y = Math.round((e.clientY - rect.top - state.pan.y) / state.zoom);
            $('#status-position').text(`${x}, ${y}`);

            if (isDragging && state.selectedIds.length > 0) {
                const dx = (e.pageX - dragStart.x) / state.zoom;
                const dy = (e.pageY - dragStart.y) / state.zoom;
                
                let newX = elementStart.x + dx;
                let newY = elementStart.y + dy;
                
                // Snap to grid
                if (state.snapEnabled) {
                    const gridSize = 20;
                    newX = Math.round(newX / gridSize) * gridSize;
                    newY = Math.round(newY / gridSize) * gridSize;
                }

                // Update selected elements
                state.selectedIds.forEach(id => {
                    const $el = $(`.canvas-element[data-id="${id}"]`);
                    $el.css({ left: newX, top: newY });
                    // Update state (but don't save yet — wait for mouseup)
                    const el = state.elements.find(el => el.id === id);
                    if (el) {
                        el.position.x = newX;
                        el.position.y = newY;
                    }
                });
            }

            if (isPanning) {
                state.pan.x += e.pageX - dragStart.x;
                state.pan.y += e.pageY - dragStart.y;
                dragStart = { x: e.pageX, y: e.pageY };
                applyPan();
            }
        });

        // Mouse up
        $(document).on('mouseup', function() {
            if (isDragging || isPanning) {
                isDragging = false;
                isPanning = false;
                state.interactionMode = 'idle';
                
                if (state.selectedIds.length > 0) {
                    updateSelectionVisuals();
                    updatePropertiesPanel();
                    scheduleAutosave();
                }
            }
        });

        // Double-click to edit text
        $surface.on('dblclick', '.canvas-element[data-type="text"]', function() {
            const $content = $(this).find('.element-text');
            $content.attr('contenteditable', 'true').focus();
            state.interactionMode = 'editing';
            
            // Select all text
            const range = document.createRange();
            range.selectNodeContents($content[0]);
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(range);
        });

        // Finish editing on blur
        $surface.on('blur', '.element-text[contenteditable="true"]', function() {
            const $el = $(this).closest('.canvas-element');
            const id = $el.data('id');
            const content = $(this).text();
            
            $(this).attr('contenteditable', 'false');
            state.interactionMode = 'idle';
            
            updateElement(id, { content });
            pushHistory();
        });

        // Scroll to zoom
        $container.on('wheel', function(e) {
            if (e.ctrlKey || e.metaKey) {
                e.preventDefault();
                const delta = e.originalEvent.deltaY > 0 ? -0.1 : 0.1;
                setZoom(state.zoom + delta);
            }
        });
    }

    // ── Property Panel Events ───────────────────────────────

    function bindPropertyPanelEvents() {
        // Position/Size changes
        $('#prop-x, #prop-y, #prop-width, #prop-height, #prop-zindex').on('input', function() {
            const id = $propertiesForm.data('editing-id');
            if (!id) return;

            const x = parseInt($('#prop-x').val()) || 0;
            const y = parseInt($('#prop-y').val()) || 0;
            const width = parseInt($('#prop-width').val()) || 50;
            const height = parseInt($('#prop-height').val()) || 50;
            const zIndex = parseInt($('#prop-zindex').val()) || 0;

            updateElement(id, {
                position: { x, y },
                size: { width, height },
                zIndex,
            });

            const $el = $(`.canvas-element[data-id="${id}"]`);
            $el.css({ left: x, top: y, width, height, zIndex });
            updateSelectionVisuals();
        });

        // Content changes
        $('#prop-content').on('input', function() {
            const id = $propertiesForm.data('editing-id');
            if (!id) return;
            
            const content = $(this).val();
            updateElement(id, { content });
        });

        // Delete button
        $('#delete-element-btn').on('click', function() {
            const id = $propertiesForm.data('editing-id');
            if (id) removeElement(id);
        });
    }

    // ── Keyboard Events ─────────────────────────────────────

    function bindKeyboardEvents() {
        // Handled globally in app.js for canvas context
    }

    // ── Zoom & Pan ──────────────────────────────────────────

    /**
     * @param {number} zoom
     */
    function setZoom(zoom) {
        state.zoom = Math.max(0.25, Math.min(3, zoom));
        applyZoom();
        $('#zoom-level').text(Math.round(state.zoom * 100) + '%');
        scheduleAutosave();
    }

    function applyZoom() {
        $surface.css('transform', `scale(${state.zoom}) translate(${state.pan.x / state.zoom}px, ${state.pan.y / state.zoom}px)`);
    }

    function applyPan() {
        $surface.css('transform', `scale(${state.zoom}) translate(${state.pan.x / state.zoom}px, ${state.pan.y / state.zoom}px)`);
    }

    // ── Element Creation ────────────────────────────────────

    /**
     * @param {number} x
     * @param {number} y
     * @param {string} type
     */
    function createElementAt(x, y, type) {
        // Snap to grid
        if (state.snapEnabled) {
            const gridSize = 20;
            x = Math.round(x / gridSize) * gridSize;
            y = Math.round(y / gridSize) * gridSize;
        }

        const sizes = {
            text: { width: 200, height: 60 },
            shape: { width: 120, height: 120 },
            image: { width: 200, height: 150 },
            link: { width: 200, height: 40 },
            code: { width: 250, height: 120 },
            embed: { width: 300, height: 200 },
        };

        const element = {
            id: Date.now(),
            type,
            content: type === 'text' ? 'New text' : type === 'link' ? 'https://' : '',
            position: { x, y },
            size: sizes[type] || { width: 100, height: 100 },
            zIndex: state.elements.length,
            styles: {},
        };

        addElement(element);
        selectElement(element.id);
        
        // If text, auto-focus for editing
        if (type === 'text') {
            setTimeout(() => {
                $(`.canvas-element[data-id="${element.id}"] .element-text`).trigger('dblclick');
            }, 50);
        }
    }

    // ── Autosave ────────────────────────────────────────────

    function startAutosave() {
        autosaveTimer = setInterval(() => save(false), 5000);
    }

    function scheduleAutosave() {
        if (autosaveTimer) clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(() => save(false), 3000);
    }

    // ── Sync Indicator ──────────────────────────────────────

    /**
     * @param {'idle'|'syncing'|'synced'|'error'} status
     */
    function updateSyncIndicator(status) {
        const $indicator = $('#sync-indicator');
        $indicator.attr('data-state', status);
        const labels = {
            idle: 'Ready',
            syncing: 'Saving...',
            synced: 'Saved',
            error: 'Error',
        };
        $indicator.find('.sync-text').text(labels[status]);
    }

    // ── Public API ──────────────────────────────────────────

    return {
        init,
        save,
        undo,
        redo,
        setZoom,
        createElementAt,
        getState: () => ({ ...state }),
    };

})(jQuery);
