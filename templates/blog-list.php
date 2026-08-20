<?php
/**
 * Blog List Template
 */
$pageTitle = 'Blog — Fulala Platform';

ob_start();
?>

<section class="blog-list">
    <header class="page-header">
        <div>
            <h1>Blog</h1>
            <p>Long-form articles and updates from the Fulala team.</p>
        </div>
        <a href="/blog/new" class="btn btn-primary">+ New Post</a>
    </header>

    <?php if (empty($posts)): ?>
        <div class="empty-state">
            <div class="empty-icon">📝</div>
            <h3>No posts yet</h3>
            <p>Be the first to write something!</p>
            <a href="/blog/new" class="btn btn-primary">Write a Post</a>
        </div>
    <?php else: ?>
        <div class="blog-posts">
            <?php foreach ($posts as $post): ?>
                <article class="blog-card">
                    <h2><a href="/blog/<?= $post['id'] ?>"><?= e($post['title']) ?></a></h2>
                    <p class="blog-excerpt"><?= e($post['excerpt'] ?? substr(strip_tags($post['content']), 0, 200)) ?></p>
                    <div class="blog-meta">
                        <time datetime="<?= $post['created_at'] ?? '' ?>"><?= timeAgo($post['created_at'] ?? 'now') ?></time>
                        <a href="/blog/<?= $post['id'] ?>" class="read-more">Read more →</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
