<?php
/**
 * Helpers — Utility functions used everywhere
 */

/**
 * Escape HTML entities (global helper for templates)
 */
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Build a nested menu tree from flat array
 * @param array $items Flat list of menu items with parent_id
 * @param int|null $parentId
 * @return array Nested tree
 */
function buildMenuTree(array $items, ?int $parentId = null): array
{
    $branch = [];
    foreach ($items as $item) {
        if ($item['parent_id'] == $parentId) {
            $children = buildMenuTree($items, (int)$item['id']);
            if ($children) {
                $item['children'] = $children;
            }
            $branch[] = $item;
        }
    }
    return $branch;
}

/**
 * Render menu tree as HTML recursively
 */
function renderMenuTree(array $items, int $depth = 0): void
{
    $tag = $depth === 0 ? 'nav class="menu-tree"' : 'ul class="menu-submenu"';
    echo "<{$tag}>";
    foreach ($items as $item) {
        $hasChildren = !empty($item['children']);
        $class = $hasChildren ? 'menu-item has-children' : 'menu-item';
        echo "<li class=\"{$class}\" data-id=\"{$item['id']}\">";
        echo "<a href=\"" . htmlspecialchars($item['url'] ?? '#') . "\">";
        echo htmlspecialchars($item['label'] ?? 'Untitled');
        echo "</a>";
        if ($hasChildren) {
            renderMenuTree($item['children'], $depth + 1);
        }
        echo "</li>";
    }
    echo str_replace('nav', 'ul', $tag) === $tag ? '</ul>' : '</nav>';
}

/**
 * Format datetime for display
 */
function timeAgo(string $datetime): string
{
    $now = new \DateTime();
    $ago = new \DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'just now';
}

/**
 * Generate a URL-safe slug
 */
function slugify(string $text): string
{
    return strtolower(preg_replace('/[^a-z0-9]+/', '-', trim($text)));
}

/**
 * CSRF token generation and validation
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrfToken() . '">';
}

function csrfCheck(): bool
{
    $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/**
 * Paginate a query
 * @return array{items: array, total: int, page: int, perPage: int, totalPages: int}
 */
function paginate(\PDO $db, string $table, string $where = '1=1', array $params = [], int $page = 1, int $perPage = 20): array
{
    $offset = ($page - 1) * $perPage;
    $total = $db->query("SELECT COUNT(*) FROM {$table} WHERE {$where}", $params)->fetchColumn();
    $items = $db->query(
        "SELECT * FROM {$table} WHERE {$where} LIMIT {$perPage} OFFSET {$offset}",
        $params
    )->fetchAll();

    return [
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'perPage' => $perPage,
        'totalPages' => (int)ceil($total / $perPage),
    ];
}
