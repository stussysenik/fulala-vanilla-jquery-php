<?php
/**
 * Single Blog Post Template
 */
ob_start();
?>

<article class="blog-post">
    <header class="blog-post-header">
        <h1><?= e($post['title']) ?></h1>
        <div class="blog-post-meta">
            <time datetime="<?= $post['created_at'] ?? '' ?>"><?= timeAgo($post['created_at'] ?? 'now') ?></time>
        </div>
    </header>
    
    <?php if (!empty($post['featured_image'])): ?>
        <img src="<?= e($post['featured_image']) ?>" alt="" class="blog-post-image">
    <?php endif; ?>
    
    <div class="blog-post-content">
        <?= nl2br(e($post['content'])) ?>
    </div>
    
    <footer class="blog-post-footer">
        <a href="/blog" class="btn">← Back to Blog</a>
    </footer>
</article>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
