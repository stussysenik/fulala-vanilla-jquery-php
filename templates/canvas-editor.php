<?php
/**
 * Canvas Editor — The full visual canvas editing experience
 * This is the core interactive surface.
 */
$pageTitle = ($page['title'] ?? 'Canvas') . ' — Fulala Platform';
$jsModule = 'canvas-editor';

ob_start();
?>

<!-- ── Canvas Editor Layout ──────────────────────────────────── -->
<div class="canvas-editor" id="canvas-editor" data-page-id="<?= $page['id'] ?>">
    
    <!-- ── Editor Toolbar ──────────────────────────────────── -->
    <div class="editor-toolbar" role="toolbar" aria-label="Canvas tools">
        <div class="toolbar-group">
            <button class="tool-btn active" data-tool="select" title="Select (V)">
                <span class="tool-icon">⬚</span>
            </button>
            <button class="tool-btn" data-tool="text" title="Text (T)">
                <span class="tool-icon">T</span>
            </button>
            <button class="tool-btn" data-tool="shape" title="Shape (S)">
                <span class="tool-icon">▢</span>
            </button>
            <button class="tool-btn" data-tool="image" title="Image (I)">
                <span class="tool-icon">🖼</span>
            </button>
            <button class="tool-btn" data-tool="link" title="Link (L)">
                <span class="tool-icon">🔗</span>
            </button>
        </div>
        
        <div class="toolbar-group">
            <button class="tool-btn" data-action="undo" title="Undo (Ctrl+Z)">↶</button>
            <button class="tool-btn" data-action="redo" title="Redo (Ctrl+Y)">↷</button>
        </div>
        
        <div class="toolbar-group">
            <button class="tool-btn" data-action="zoom-in" title="Zoom In">+</button>
            <span class="zoom-level" id="zoom-level">100%</span>
            <button class="tool-btn" data-action="zoom-out" title="Zoom Out">−</button>
            <button class="tool-btn" data-action="zoom-fit" title="Fit to Screen">⊡</button>
        </div>
        
        <div class="toolbar-group toolbar-right">
            <button class="tool-btn" data-action="toggle-grid" title="Toggle Grid">#</button>
            <button class="tool-btn" data-action="toggle-snap" title="Snap to Grid">⊞</button>
            <button class="btn btn-sm btn-primary" data-action="save-canvas" id="save-btn">
                <span class="save-label">Save</span>
                <span class="save-spinner" style="display:none">⏳</span>
            </button>
        </div>
    </div>

    <!-- ── Editor Body ─────────────────────────────────────── -->
    <div class="editor-body">
        <!-- Left Sidebar: Layers & Elements -->
        <aside class="editor-sidebar editor-sidebar-left" id="layers-panel">
            <h3>Layers</h3>
            <ul class="layers-list" id="layers-list">
                <!-- Populated by JS from canvas state -->
                <li class="layer-empty">No elements yet</li>
            </ul>
        </aside>

        <!-- Main Canvas Surface -->
        <div class="editor-canvas-container" id="canvas-container">
            <!-- Grid background (CSS) -->
            <div class="canvas-grid-bg"></div>
            
            <!-- The actual canvas surface where elements live -->
            <div class="canvas-surface" id="canvas-surface" 
                 data-zoom="1" data-pan-x="0" data-pan-y="0">
                <!-- Elements rendered here by JS -->
                <?php foreach ($elements as $el): ?>
                    <div class="canvas-element" 
                         data-id="<?= $el['id'] ?>"
                         data-type="<?= e($el['type']) ?>"
                         style="position:absolute;left:<?= json_decode($el['position'], true)['x'] ?? 0 ?>px;top:<?= json_decode($el['position'], true)['y'] ?? 0 ?>px;z-index:<?= $el['z_index'] ?>">
                        <?php if ($el['type'] === 'text'): ?>
                            <div class="element-content" contenteditable="false"><?= e($el['content']) ?></div>
                        <?php elseif ($el['type'] === 'shape'): ?>
                            <div class="element-shape"></div>
                        <?php elseif ($el['type'] === 'image'): ?>
                            <img src="<?= e($el['content']) ?>" alt="Canvas image" loading="lazy">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Selection box (shown when elements are selected) -->
            <div class="selection-box" id="selection-box" style="display:none">
                <div class="resize-handle nw"></div>
                <div class="resize-handle ne"></div>
                <div class="resize-handle sw"></div>
                <div class="resize-handle se"></div>
            </div>
        </div>

        <!-- Right Sidebar: Properties Panel -->
        <aside class="editor-sidebar editor-sidebar-right" id="properties-panel">
            <div class="properties-empty" id="properties-empty">
                <p>Select an element to edit its properties</p>
            </div>
            <div class="properties-form" id="properties-form" style="display:none">
                <h3>Properties</h3>
                <div class="form-group">
                    <label>Type</label>
                    <span id="prop-type" class="prop-value"></span>
                </div>
                <div class="form-group">
                    <label>Position X</label>
                    <input type="number" id="prop-x" step="1">
                </div>
                <div class="form-group">
                    <label>Position Y</label>
                    <input type="number" id="prop-y" step="1">
                </div>
                <div class="form-group">
                    <label>Width</label>
                    <input type="number" id="prop-width" step="1">
                </div>
                <div class="form-group">
                    <label>Height</label>
                    <input type="number" id="prop-height" step="1">
                </div>
                <div class="form-group" id="prop-content-group">
                    <label>Content</label>
                    <textarea id="prop-content" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label>Z-Index</label>
                    <input type="number" id="prop-zindex" step="1">
                </div>
                <div class="form-actions">
                    <button class="btn btn-sm btn-danger" id="delete-element-btn">Delete</button>
                </div>
            </div>
        </aside>
    </div>

    <!-- ── Status Bar ──────────────────────────────────────── -->
    <div class="editor-statusbar">
        <span id="status-tool">Tool: Select</span>
        <span id="status-selection">No selection</span>
        <span id="status-position">0, 0</span>
        <span id="status-autosave">Autosave: On</span>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
