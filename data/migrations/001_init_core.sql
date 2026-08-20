-- ──────────────────────────────────────────────────────────
-- Fulala Platform — Database Migration 001: Core Schema
-- levelsio style: hand-written SQL, no migration library
-- ──────────────────────────────────────────────────────────

-- ── Users ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK(role IN ('admin','user','moderator')),
    avatar_url TEXT,
    bio TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ── Sites (registered domain services) ────────────────────
CREATE TABLE IF NOT EXISTS sites (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    description TEXT,
    icon TEXT,
    route TEXT NOT NULL,
    active INTEGER NOT NULL DEFAULT 1,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ── Menu System (data-synced) ─────────────────────────────
CREATE TABLE IF NOT EXISTS menu_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL,
    url TEXT,
    icon TEXT,
    parent_id INTEGER REFERENCES menu_items(id) ON DELETE CASCADE,
    site_id INTEGER REFERENCES sites(id),
    sort_order INTEGER NOT NULL DEFAULT 0,
    active INTEGER NOT NULL DEFAULT 1,
    required_role TEXT DEFAULT 'user',
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ── Canvas Pages ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS canvas_pages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    description TEXT,
    user_id INTEGER REFERENCES users(id),
    current_state TEXT DEFAULT '{}',
    thumbnail_url TEXT,
    deleted INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ── Canvas Elements (visual canvas components) ────────────
CREATE TABLE IF NOT EXISTS canvas_elements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    page_id INTEGER NOT NULL REFERENCES canvas_pages(id) ON DELETE CASCADE,
    type TEXT NOT NULL CHECK(type IN ('text','image','shape','link','embed','code','container')),
    content TEXT DEFAULT '',
    styles TEXT DEFAULT '{}',
    position TEXT DEFAULT '{"x":0,"y":0}',
    size TEXT DEFAULT '{"width":200,"height":100}',
    z_index INTEGER NOT NULL DEFAULT 0,
    parent_id INTEGER REFERENCES canvas_elements(id) ON DELETE CASCADE,
    locked INTEGER NOT NULL DEFAULT 0,
    hidden INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ── Canvas States (version history / autosave) ────────────
CREATE TABLE IF NOT EXISTS canvas_states (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    page_id INTEGER NOT NULL REFERENCES canvas_pages(id) ON DELETE CASCADE,
    state_data TEXT NOT NULL,
    thumbnail_url TEXT,
    label TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ── Canvas Comments / Annotations ─────────────────────────
CREATE TABLE IF NOT EXISTS canvas_comments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    page_id INTEGER NOT NULL REFERENCES canvas_pages(id) ON DELETE CASCADE,
    element_id INTEGER REFERENCES canvas_elements(id) ON DELETE SET NULL,
    user_id INTEGER REFERENCES users(id),
    content TEXT NOT NULL,
    position TEXT DEFAULT '{"x":0,"y":0}',
    resolved INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ── Indexes for performance ───────────────────────────────
CREATE INDEX IF NOT EXISTS idx_canvas_elements_page ON canvas_elements(page_id);
CREATE INDEX IF NOT EXISTS idx_canvas_states_page ON canvas_states(page_id);
CREATE INDEX IF NOT EXISTS idx_menu_parent ON menu_items(parent_id);
CREATE INDEX IF NOT EXISTS idx_canvas_pages_user ON canvas_pages(user_id);

-- ── Default Data ──────────────────────────────────────────
INSERT OR IGNORE INTO sites (slug, name, description, icon, route, sort_order) VALUES
    ('canvas', 'Visual Canvas', 'Create and edit visual documents', '🎨', '/canvas', 1),
    ('blog', 'Blog', 'Long-form articles and updates', '📝', '/blog', 2),
    ('wiki', 'Wiki', 'Knowledge base and documentation', '📚', '/wiki', 3),
    ('forum', 'Forum', 'Discussions and community', '💬', '/forum', 4);

INSERT OR IGNORE INTO menu_items (label, url, icon, sort_order) VALUES
    ('Dashboard', '/', '🏠', 1),
    ('Canvas', '/canvas', '🎨', 2),
    ('Blog', '/blog', '📝', 3),
    ('Wiki', '/wiki', '📚', 4),
    ('Forum', '/forum', '💬', 5);

-- Default admin user (password: admin123 — change in production!)
INSERT OR IGNORE INTO users (name, email, password_hash, role) VALUES
    ('Admin', 'admin@fulala.local', '$2y$12$LJ3m4ys3Lk8nFgQOIc/MNOxHBMGxPJsGK5bCBN3CFqGNmZg6u5hG6', 'admin');
