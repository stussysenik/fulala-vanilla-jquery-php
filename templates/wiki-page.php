<?php
/**
 * Single Wiki Page Template
 */
ob_start();
?>

<article class="wiki-page">
    <header class="wiki-page-header">
        <h1><?= e($page['title']) ?></h1>
        <div class="wiki-page-meta">
            <time datetime="<?= $page['updated_at'] ?? '' ?>">Updated <?= timeAgo($page['updated_at'] ?? 'now') ?></time>
            <a href="/wiki/<?= $page['id'] ?>/edit" class="btn btn-sm">Edit</a>
        </div>
    </header>
    
    <div class="wiki-page-content">
        <?= nl2br(e($page['content'])) ?>
    </div>
    
    <footer class="wiki-page-footer">
        <a href="/wiki" class="btn">← Back to Wiki</a>
    </footer>
</article>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
