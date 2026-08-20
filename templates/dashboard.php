<?php
/**
 * Dashboard — The main hub showing all sites + recent canvas states
 * Visual overview of the entire platform
 */
$pageTitle = 'Dashboard — Fulala Platform';
$jsModule = 'dashboard';

ob_start();
?>

<section class="dashboard">
    <h1>Dashboard</h1>
    <p class="subtitle">Your consolidated workspace. Everything in one place.</p>

    <!-- ── Site Cards ────────────────────────────────────── -->
    <div class="site-grid">
        <?php foreach ($sites as $site): ?>
            <article class="site-card" data-site="<?= e($site['slug']) ?>">
                <div class="site-card-icon"><?= e($site['icon'] ?? '📄') ?></div>
                <h3><?= e($site['name']) ?></h3>
                <p><?= e($site['description'] ?? '') ?></p>
                <a href="<?= e($site['route']) ?>" class="btn btn-primary">Open →</a>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- ── Recent Canvas States ──────────────────────────── -->
    <section class="recent-canvas">
        <h2>Recent Canvas Pages</h2>
        <?php if (empty($recent)): ?>
            <p class="empty-state">No canvas pages yet. <a href="/canvas">Create your first one →</a></p>
        <?php else: ?>
            <div class="canvas-list">
                <?php foreach ($recent as $item): ?>
                    <a href="/canvas/<?= $item['page_id'] ?>" class="canvas-item">
                        <div class="canvas-item-info">
                            <strong>Page #<?= $item['page_id'] ?></strong>
                            <time><?= timeAgo($item['created_at']) ?></time>
                        </div>
                        <span class="canvas-item-arrow">→</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- ── Quick Stats ───────────────────────────────────── -->
    <section class="quick-stats">
        <div class="stat-card">
            <span class="stat-number" data-count="sites"><?= count($sites) ?></span>
            <span class="stat-label">Active Sites</span>
        </div>
        <div class="stat-card">
            <span class="stat-number" data-count="canvas"><?= count($recent) ?></span>
            <span class="stat-label">Canvas Pages</span>
        </div>
        <div class="stat-card">
            <span class="stat-number" data-count="sync">0</span>
            <span class="stat-label">Pending Syncs</span>
        </div>
    </section>
</section>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
