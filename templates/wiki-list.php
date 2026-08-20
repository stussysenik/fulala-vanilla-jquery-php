<?php
/**
 * Wiki List Template
 */
$pageTitle = 'Wiki — Fulala Platform';

ob_start();
?>

<section class="wiki-list">
    <header class="page-header">
        <div>
            <h1>Wiki</h1>
            <p>Knowledge base and documentation for the Fulala Platform.</p>
        </div>
        <a href="/wiki/new" class="btn btn-primary">+ New Page</a>
    </header>

    <?php if (empty($pages)): ?>
        <div class="empty-state">
            <div class="empty-icon">📚</div>
            <h3>No wiki pages yet</h3>
            <p>Start building the knowledge base.</p>
        </div>
    <?php else: ?>
        <div class="wiki-grid">
            <?php foreach ($pages as $page): ?>
                <a href="/wiki/<?= $page['id'] ?>" class="wiki-card">
                    <h3><?= e($page['title']) ?></h3>
                    <p><?= e(substr(strip_tags($page['content']), 0, 100)) ?>...</p>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
