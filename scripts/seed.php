#!/usr/bin/env php
<?php
/**
 * Fulala Platform — Database Seeder
 * 
 * Populates the database with sample data for development.
 * 
 * Usage: php scripts/seed.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';

$db = Fulala\Core\Database::getInstance();

echo "Seeding Fulala Platform...\n\n";

// ── Seed Blog Posts ─────────────────────────────────────────
$blogPosts = [
    [
        'title' => 'Welcome to Fulala Platform',
        'slug' => 'welcome-to-fulala',
        'excerpt' => 'A lean, consolidated monorepo for building anything.',
        'content' => "Fulala Platform is built on the levelsio lean stack: plain PHP, SQLite, vanilla jQuery. No frameworks, no bloat.\n\nThis is where all your sites live as one service — blog, wiki, forum, and the visual canvas.",
        'published' => 1,
    ],
    [
        'title' => 'The Visual Canvas — Edit Anything',
        'slug' => 'visual-canvas',
        'excerpt' => 'The canvas is your infinite visual workspace.',
        'content' => "The visual canvas lets you create, arrange, and connect elements visually. Every change is saved to SQLite in real-time. The menu system is data-synced — change the menu in one place, see it update everywhere.\n\nMatt Pocock patterns keep the state management strict and predictable.",
        'published' => 1,
    ],
    [
        'title' => 'Data-Synced Menus Explained',
        'slug' => 'data-synced-menus',
        'excerpt' => 'Why your menus should come from the database.',
        'content' => "Hardcoded menus are a maintenance nightmare. Fulala's menus are stored in SQLite, fetched via API, and rendered on the client. They auto-sync every 30 seconds. You can even drag-and-drop reorder them.\n\nChange propagates to all connected clients instantly.",
        'published' => 1,
    ],
];

foreach ($blogPosts as $post) {
    $db->query(
        "INSERT OR IGNORE INTO blog_posts (user_id, title, slug, excerpt, content, published, created_at) VALUES (1, ?, ?, ?, ?, ?, datetime('now'))",
        [$post['title'], $post['slug'], $post['excerpt'], $post['content'], $post['published']]
    );
    echo "  ✓ Blog: {$post['title']}\n";
}

// ── Seed Wiki Pages ─────────────────────────────────────────
$wikiPages = [
    ['title' => 'Getting Started', 'slug' => 'getting-started', 'content' => "# Getting Started\n\n1. Run `php scripts/migrate.php up`\n2. Run `php scripts/seed.php`\n3. Start server: `php -S localhost:8080`\n4. Visit http://localhost:8080"],
    ['title' => 'Architecture', 'slug' => 'architecture', 'content' => "# Architecture\n\n- **Core**: Shared kernel (Router, Database, Auth, Validation)\n- **Sites**: Domain services (Blog, Wiki, Forum, Canvas)\n- **Templates**: Server-side PHP rendering\n- **Public**: Single entry point (index.php)"],
    ['title' => 'Canvas Guide', 'slug' => 'canvas-guide', 'content' => "# Canvas Guide\n\n## Tools\n- **Select (V)**: Click to select, drag to move\n- **Text (T)**: Click canvas to add text\n- **Shape (S)**: Click to add shapes\n- **Image (I)**: Click to place image frames\n\n## Shortcuts\n- `Ctrl+Z` Undo\n- `Ctrl+Y` Redo\n- `Ctrl+S` Save\n- `Delete` Remove selected"],
];

foreach ($wikiPages as $page) {
    $db->query(
        "INSERT OR IGNORE INTO wiki_pages (title, slug, content) VALUES (?, ?, ?)",
        [$page['title'], $page['slug'], $page['content']]
    );
    echo "  ✓ Wiki: {$page['title']}\n";
}

// ── Seed Forum ──────────────────────────────────────────────
$db->query("INSERT OR IGNORE INTO forum_categories (name, slug, description, sort_order) VALUES ('General', 'general', 'General discussion', 1)");
$db->query("INSERT OR IGNORE INTO forum_categories (name, slug, description, sort_order) VALUES ('Canvas', 'canvas', 'Canvas tips and tricks', 2)");
$db->query("INSERT OR IGNORE INTO forum_categories (name, slug, description, sort_order) VALUES ('Feedback', 'feedback', 'Suggestions and bug reports', 3)");

$db->query("INSERT OR IGNORE INTO forum_threads (category_id, user_id, title, slug) VALUES (1, 1, 'Introduce Yourself', 'introduce-yourself')");
$db->query("INSERT OR IGNORE INTO forum_threads (category_id, user_id, title, slug) VALUES (2, 1, 'Canvas Tips & Tricks', 'canvas-tips')");

echo "  ✓ Forum categories\n";
echo "  ✓ Forum threads\n";

// ── Seed Canvas Pages ───────────────────────────────────────
$db->query(
    "INSERT OR IGNORE INTO canvas_pages (id, title, slug, description, user_id, current_state) VALUES (1, 'Welcome Canvas', 'welcome', 'A sample canvas page', 1, ?)",
    [json_encode(['elements' => [], 'zoom' => 1, 'pan' => ['x' => 0, 'y' => 0]])]
);

// Add some sample elements
$db->query(
    "INSERT OR IGNORE INTO canvas_elements (id, page_id, type, content, styles, position, size, z_index) VALUES (1, 1, 'text', 'Welcome to Fulala Canvas!', '{}', '{\"x\":100,\"y\":80}', '{\"width\":300,\"height\":60}', 1)"
);
$db->query(
    "INSERT OR IGNORE INTO canvas_elements (id, page_id, type, content, styles, position, size, z_index) VALUES (2, 1, 'text', 'Click tools to add elements. Drag to move. Edit properties in the sidebar.', '{}', '{\"x\":100,\"y\":160}', '{\"width\":350,\"height\":80}', 2)"
);
$db->query(
    "INSERT OR IGNORE INTO canvas_elements (id, page_id, type, content, styles, position, size, z_index) VALUES (3, 1, 'shape', '', '{\"background\":\"#6366f1\",\"borderRadius\":\"12px\"}', '{\"x\":500,\"y\":100}', '{\"width\":150,\"height\":150}', 0)"
);

echo "  ✓ Canvas pages + elements\n";

echo "\nSeeding complete! 🎉\n";
echo "Default login: admin@fulala.local / admin123\n";
