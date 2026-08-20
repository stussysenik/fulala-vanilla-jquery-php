<?php
/**
 * Forum List Template
 */
$pageTitle = 'Forum — Fulala Platform';

ob_start();
?>

<section class="forum-list">
    <header class="page-header">
        <div>
            <h1>Forum</h1>
            <p>Discussions, questions, and community.</p>
        </div>
        <a href="/forum/new" class="btn btn-primary">+ New Thread</a>
    </header>

    <?php if (empty($threads)): ?>
        <div class="empty-state">
            <div class="empty-icon">💬</div>
            <h3>No threads yet</h3>
            <p>Start the first conversation!</p>
        </div>
    <?php else: ?>
        <div class="forum-threads">
            <?php foreach ($threads as $thread): ?>
                <div class="forum-thread">
                    <div class="forum-thread-main">
                        <h3><a href="/forum/thread/<?= $thread['id'] ?>"><?= e($thread['title']) ?></a></h3>
                        <div class="forum-thread-meta">
                            <span class="thread-author"><?= e($thread['author_name'] ?? 'Anonymous') ?></span>
                            <time><?= timeAgo($thread['last_activity']) ?></time>
                        </div>
                    </div>
                    <div class="forum-thread-stats">
                        <span class="stat-replies"><?= $thread['reply_count'] ?? 0 ?> replies</span>
                        <span class="stat-views"><?= $thread['view_count'] ?? 0 ?> views</span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
