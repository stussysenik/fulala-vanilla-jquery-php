<!DOCTYPE html>
<html lang="en" data-theme="auto">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Fulala Platform' ?></title>
    
    <!-- UnoCSS — utility-first, instant build -->
    <script src="https://cdn.jsdelivr.net/npm/@unocss/runtime@0.58.0/preset-uno.iife.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@unocss/runtime@0.58.0/preset-attributify.iife.min.js"></script>
    <script>
        window.__unocss = {
            presets: [
                () => window.__unocss_runtime.presetUno(),
                () => window.__unocss_runtime.presetAttributify(),
            ],
            theme: {
                colors: {
                    primary: {
                        50: '#eef2ff', 100: '#e0e7ff', 200: '#c7d2fe',
                        300: '#a5b4fc', 400: '#818cf8', 500: '#6366f1',
                        600: '#4f46e5', 700: '#4338ca', 800: '#3730a3',
                        900: '#312e81',
                    },
                    surface: {
                        DEFAULT: '#ffffff', 50: '#f8fafc', 100: '#f1f5f9',
                        200: '#e2e8f0', 300: '#cbd5e1', 400: '#94a3b8',
                        500: '#64748b', 600: '#475569', 700: '#334155',
                        800: '#1e293b', 900: '#0f172a',
                    }
                }
            }
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/@unocss/runtime@0.58.0/uno.global.min.js"></script>
    
    <!-- Tachyons — functional CSS toolkit -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tachyons@4.12.0/css/tachyons.min.css">
    
    <!-- Fulala custom styles (UnoCSS + Tachyons overrides) -->
    <link rel="stylesheet" href="/assets/css/app.css">
    
    <!-- jQuery (CDN, cached) -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
</head>
<body>
    <!-- ── Data-Synced Menu ────────────────────────────── -->
    <header class="app-header">
        <div class="header-brand">
            <a href="/" class="logo">
                <span class="logo-icon">🏗️</span>
                <span class="logo-text">Fulala</span>
            </a>
        </div>
        
        <!-- Menu loads from server via API, syncs with state -->
        <nav id="main-menu" class="main-menu" data-sync="/api/menu">
            <!-- Populated by JS via data-synced menu system -->
            <ul class="menu-loading"><li>Loading...</li></ul>
        </nav>
        
        <div class="header-actions">
            <?php if (isset($user) && $user): ?>
                <div class="user-menu">
                    <button class="user-menu-toggle" aria-label="User menu">
                        <?= htmlspecialchars($user['name']) ?>
                    </button>
                    <ul class="user-menu-dropdown">
                        <li><a href="/profile">Profile</a></li>
                        <li><a href="/settings">Settings</a></li>
                        <li><a href="/logout">Logout</a></li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="/login" class="btn btn-sm">Login</a>
            <?php endif; ?>
        </div>
    </header>

    <!-- ── Flash Messages ──────────────────────────────── -->
    <?php $flash = \Fulala\Core\Response::getFlash(); ?>
    <?php if (!empty($flash)): ?>
        <div class="flash-messages">
            <?php foreach ($flash as $msg): ?>
                <div class="flash flash-<?= $msg['type'] ?>" role="alert">
                    <?= htmlspecialchars($msg['message']) ?>
                    <button class="flash-close" onclick="this.parentElement.remove()">×</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- ── Main Content ────────────────────────────────── -->
    <main class="app-main">
        <?= $content ?? '' ?>
    </main>

    <!-- ── Footer ──────────────────────────────────────── -->
    <footer class="app-footer">
        <p>Fulala Platform — Built with ❤️ using the levelsio lean stack</p>
    </footer>

    <!-- ── Toast Container (global notifications) ──────── -->
    <div id="toast-container" class="toast-container"></div>

    <!-- ── Global State Indicator ───────────────────────── -->
    <div id="sync-indicator" class="sync-indicator" data-state="idle">
        <span class="sync-dot"></span>
        <span class="sync-text">Synced</span>
    </div>

    <!-- ── Scripts (load order matters) ────────────────── -->
    <script src="/assets/js/core/api.js"></script>
    <script src="/assets/js/core/state.js"></script>
    <script src="/assets/js/core/router.js"></script>
    <script src="/assets/js/core/component.js"></script>
    <script src="/assets/js/core/menu.js"></script>
    <script src="/assets/js/core/toast.js"></script>
    
    <!-- Page-specific module (set by individual views) -->
    <?php if (isset($jsModule)): ?>
        <script src="/assets/js/sites/<?= $jsModule ?>.js"></script>
    <?php endif; ?>
    
    <!-- App bootstrap -->
    <script src="/assets/js/core/app.js"></script>
</body>
</html>
