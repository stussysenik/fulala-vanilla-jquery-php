<?php
/**
 * Canvas List — Overview of all visual canvas pages
 */
$pageTitle = 'Canvas — Fulala Platform';
$jsModule = 'canvas';

ob_start();
?>

<section class="canvas-overview">
    <header class="page-header">
        <div>
            <h1>Visual Canvas</h1>
            <p>Create, edit, and collaborate on visual documents.</p>
        </div>
        <button class="btn btn-primary" id="new-canvas-btn" data-action="create-canvas">
            + New Canvas
        </button>
    </header>

    <!-- ── Canvas Grid ────────────────────────────────────── -->
    <div class="canvas-grid" id="canvas-grid">
        <?php if (empty($pages)): ?>
            <div class="empty-state">
                <p>No canvas pages yet.</p>
                <button class="btn btn-primary" data-action="create-canvas">Create your first canvas</button>
            </div>
        <?php else: ?>
            <?php foreach ($pages as $page): ?>
                <article class="canvas-card" data-id="<?= $page['id'] ?>">
                    <div class="canvas-card-preview">
                        <?php if ($page['thumbnail_url']): ?>
                            <img src="<?= e($page['thumbnail_url']) ?>" alt="">
                        <?php else: ?>
                            <div class="canvas-card-placeholder">
                                <span>🎨</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="canvas-card-info">
                        <h3><?= e($page['title']) ?></h3>
                        <p><?= e($page['description'] ?? 'No description') ?></p>
                        <div class="canvas-card-meta">
                            <time><?= timeAgo($page['updated_at']) ?></time>
                            <span class="badge"><?= $page['id'] ?></span>
                        </div>
                    </div>
                    <div class="canvas-card-actions">
                        <a href="/canvas/<?= $page['id'] ?>" class="btn btn-sm">Open</a>
                        <button class="btn btn-sm btn-danger" data-action="delete-canvas" data-id="<?= $page['id'] ?>">×</button>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
