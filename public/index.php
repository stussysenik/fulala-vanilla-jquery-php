<?php
/**
 * Fulala Platform — Front Controller
 * Single entry point. Everything routes through here.
 */

declare(strict_types=1);

// ── Boot ──────────────────────────────────────────────────────────
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Router.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Response.php';
require_once __DIR__ . '/../core/Component.php';
require_once __DIR__ . '/../core/Validation.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../config/app.php';

// ── Session ───────────────────────────────────────────────────────
session_start();

// ── Database ──────────────────────────────────────────────────────
$db = Fulala\Core\Database::getInstance();

// ── Auth ──────────────────────────────────────────────────────────
$auth = new Fulala\Core\Auth($db);

// ── Router ────────────────────────────────────────────────────────
$router = new Fulala\Core\Router();

// ══════════════════════════════════════════════════════════════════
// ROUTES
// ══════════════════════════════════════════════════════════════════

// ── Dashboard (Canvas Hub) ───────────────────────────────────────
$router->get('/', function() use ($db, $auth) {
    $sites = $db->query("SELECT * FROM sites WHERE active = 1 ORDER BY sort_order")->fetchAll();
    $recent = $db->query("SELECT * FROM canvas_states ORDER BY created_at DESC LIMIT 10")->fetchAll();
    $user = $auth->user();
    $pageTitle = 'Dashboard — Fulala Platform';
    $jsModule = 'dashboard';
    
    ob_start();
    include __DIR__ . '/../templates/dashboard.php';
    $content = ob_get_clean();
    include __DIR__ . '/../templates/layout.php';
});

// ── Canvas Pages ─────────────────────────────────────────────────
$router->get('/canvas', function() use ($db) {
    $pages = $db->query("SELECT * FROM canvas_pages WHERE deleted = 0 ORDER BY updated_at DESC")->fetchAll();
    $pageTitle = 'Canvas — Fulala Platform';
    $jsModule = 'canvas';
    
    ob_start();
    include __DIR__ . '/../templates/canvas.php';
    $content = ob_get_clean();
    include __DIR__ . '/../templates/layout.php';
});

$router->get('/canvas/(\d+)', function($id) use ($db) {
    $page = $db->query("SELECT * FROM canvas_pages WHERE id = ?", [$id])->fetch();
    if (!$page) { http_response_code(404); echo "Not found"; return; }
    $elements = $db->query("SELECT * FROM canvas_elements WHERE page_id = ? ORDER BY z_index", [$id])->fetchAll();
    
    // Pass to template
    $pageTitle = ($page['title'] ?? 'Canvas') . ' — Fulala Platform';
    $jsModule = 'canvas-editor';
    
    ob_start();
    include __DIR__ . '/../templates/canvas-editor.php';
    $content = ob_get_clean();
    include __DIR__ . '/../templates/layout.php';
});

// ── Blog ─────────────────────────────────────────────────────────
$router->get('/blog', function() use ($db) {
    $posts = $db->query("SELECT * FROM blog_posts WHERE published = 1 ORDER BY created_at DESC LIMIT 20")->fetchAll();
    $pageTitle = 'Blog — Fulala Platform';
    
    ob_start();
    include __DIR__ . '/../templates/blog-list.php';
    $content = ob_get_clean();
    include __DIR__ . '/../templates/layout.php';
});

$router->get('/blog/(\d+)', function($id) use ($db) {
    $post = $db->query("SELECT * FROM blog_posts WHERE id = ?", [$id])->fetch();
    if (!$post) { http_response_code(404); echo "Not found"; return; }
    $pageTitle = $post['title'] . ' — Fulala Platform';
    
    ob_start();
    include __DIR__ . '/../templates/blog-post.php';
    $content = ob_get_clean();
    include __DIR__ . '/../templates/layout.php';
});

// ── Wiki ─────────────────────────────────────────────────────────
$router->get('/wiki', function() use ($db) {
    $pages = $db->query("SELECT * FROM wiki_pages ORDER BY title")->fetchAll();
    $pageTitle = 'Wiki — Fulala Platform';
    
    ob_start();
    include __DIR__ . '/../templates/wiki-list.php';
    $content = ob_get_clean();
    include __DIR__ . '/../templates/layout.php';
});

$router->get('/wiki/(\d+)', function($id) use ($db) {
    $page = $db->query("SELECT * FROM wiki_pages WHERE id = ?", [$id])->fetch();
    if (!$page) { http_response_code(404); echo "Not found"; return; }
    $pageTitle = $page['title'] . ' — Fulala Platform';
    
    ob_start();
    include __DIR__ . '/../templates/wiki-page.php';
    $content = ob_get_clean();
    include __DIR__ . '/../templates/layout.php';
});

// ── Forum ────────────────────────────────────────────────────────
$router->get('/forum', function() use ($db) {
    $threads = $db->query("
        SELECT t.*, u.name as author_name, 
               (SELECT COUNT(*) FROM forum_posts WHERE thread_id = t.id) - 1 as reply_count
        FROM forum_threads t 
        JOIN users u ON t.user_id = u.id 
        ORDER BY t.last_activity DESC LIMIT 30
    ")->fetchAll();
    $pageTitle = 'Forum — Fulala Platform';
    
    ob_start();
    include __DIR__ . '/../templates/forum-list.php';
    $content = ob_get_clean();
    include __DIR__ . '/../templates/layout.php';
});

// ══════════════════════════════════════════════════════════════════
// API ROUTES
// ══════════════════════════════════════════════════════════════════

// ── Canvas: Save State ───────────────────────────────────────────
$router->post('/api/canvas/save', function() use ($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    $pageId = (int)($data['page_id'] ?? 0);
    $state = $data['state'] ?? [];
    
    $db->query(
        "INSERT INTO canvas_states (page_id, state_data, created_at) VALUES (?, ?, datetime('now'))",
        [$pageId, json_encode($state)]
    );
    
    $db->query(
        "UPDATE canvas_pages SET current_state = ?, updated_at = datetime('now') WHERE id = ?",
        [json_encode($state), $pageId]
    );
    
    Fulala\Core\Response::json(['ok' => true, 'id' => $db->lastInsertId()]);
});

// ── Canvas: Get State ────────────────────────────────────────────
$router->get('/api/canvas/(\d+)/state', function($id) use ($db) {
    $page = $db->query("SELECT current_state FROM canvas_pages WHERE id = ?", [$id])->fetch();
    Fulala\Core\Response::json(['state' => json_decode($page['current_state'] ?? '{}', true)]);
});

// ── Canvas: Create Page ──────────────────────────────────────────
$router->post('/api/canvas/pages', function() use ($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    $title = $data['title'] ?? 'Untitled';
    $slug = slugify($title) . '-' . time();
    
    $db->query(
        "INSERT INTO canvas_pages (title, slug, current_state, created_at) VALUES (?, ?, '{}', datetime('now'))",
        [$title, $slug]
    );
    
    Fulala\Core\Response::json(['ok' => true, 'id' => $db->lastInsertId(), 'slug' => $slug]);
});

// ── Canvas: Delete Page ──────────────────────────────────────────
$router->delete('/api/canvas/(\d+)', function($id) use ($db) {
    $db->query("UPDATE canvas_pages SET deleted = 1 WHERE id = ?", [$id]);
    Fulala\Core\Response::json(['ok' => true]);
});

// ── Canvas: Elements CRUD ────────────────────────────────────────
$router->post('/api/canvas/elements', function() use ($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    $db->query(
        "INSERT INTO canvas_elements (page_id, type, content, styles, position, size, z_index, created_at) 
         VALUES (?, ?, ?, ?, ?, ?, ?, datetime('now'))",
        [
            $data['page_id'],
            $data['type'],
            $data['content'] ?? '',
            json_encode($data['styles'] ?? []),
            json_encode($data['position'] ?? ['x' => 0, 'y' => 0]),
            json_encode($data['size'] ?? ['width' => 200, 'height' => 100]),
            $data['z_index'] ?? 0,
        ]
    );
    Fulala\Core\Response::json(['ok' => true, 'id' => $db->lastInsertId()]);
});

$router->put('/api/canvas/elements/(\d+)', function($id) use ($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    $db->query(
        "UPDATE canvas_elements SET content = ?, styles = ?, position = ?, size = ?, z_index = ? WHERE id = ?",
        [
            $data['content'] ?? '',
            json_encode($data['styles'] ?? []),
            json_encode($data['position'] ?? ['x' => 0, 'y' => 0]),
            json_encode($data['size'] ?? ['width' => 200, 'height' => 100]),
            $data['z_index'] ?? 0,
            $id,
        ]
    );
    Fulala\Core\Response::json(['ok' => true]);
});

$router->delete('/api/canvas/elements/(\d+)', function($id) use ($db) {
    $db->query("DELETE FROM canvas_elements WHERE id = ?", [$id]);
    Fulala\Core\Response::json(['ok' => true]);
});

// ── Menu: Data-Synced Menu API ───────────────────────────────────
$router->get('/api/menu', function() use ($db) {
    $menu = $db->query("SELECT * FROM menu_items WHERE active = 1 ORDER BY parent_id NULLS FIRST, sort_order")->fetchAll();
    Fulala\Core\Response::json(['menu' => buildMenuTree($menu)]);
});

$router->put('/api/menu', function() use ($db) {
    $data = json_decode(file_get_contents('php://input'), true);
    foreach ($data['items'] as $item) {
        $db->query(
            "UPDATE menu_items SET sort_order = ?, parent_id = ?, active = ? WHERE id = ?",
            [$item['sort_order'], $item['parent_id'] ?? null, $item['active'] ? 1 : 0, $item['id']]
        );
    }
    Fulala\Core\Response::json(['ok' => true]);
});

// ── Auth: Login/Logout ───────────────────────────────────────────
$router->post('/api/login', function() use ($db, $auth) {
    $data = json_decode(file_get_contents('php://input'), true);
    $result = $auth->login($data['email'] ?? '', $data['password'] ?? '');
    
    if ($result) {
        Fulala\Core\Response::json(['ok' => true, 'user' => $auth->user()]);
    } else {
        Fulala\Core\Response::json(['ok' => false, 'error' => 'Invalid credentials'], 401);
    }
});

$router->post('/api/logout', function() use ($auth) {
    $auth->logout();
    Fulala\Core\Response::json(['ok' => true]);
});

// ── Health Check ─────────────────────────────────────────────────
$router->get('/api/health', function() use ($db) {
    $db->query("SELECT 1");
    Fulala\Core\Response::json([
        'ok' => true,
        'service' => 'fulala-platform',
        'time' => date('c'),
        'php' => PHP_VERSION,
    ]);
});

// ══════════════════════════════════════════════════════════════════
// DISPATCH
// ══════════════════════════════════════════════════════════════════
$router->dispatch($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD']);
