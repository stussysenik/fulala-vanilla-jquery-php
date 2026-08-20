#!/usr/bin/env php
<?php
/**
 * Fulala Platform — Development Server
 * 
 * Usage: php scripts/serve.php [port]
 * 
 * A simple wrapper around PHP's built-in server with migration check.
 */

declare(strict_types=1);

$port = $argv[1] ?? '8080';
$root = __DIR__ . '/../public';

echo "\n🏗️  Fulala Platform\n";
echo "────────────────────────────────────\n";

// Check if database exists
$dbPath = __DIR__ . '/../data/databases/fulala.db';
if (!file_exists($dbPath)) {
    echo "⚠️  Database not found. Run migrations first:\n";
    echo "   php scripts/migrate.php up\n\n";
    echo "   php scripts/seed.php\n\n";
}

echo "🚀 Starting server at http://localhost:{$port}\n";
echo "   Press Ctrl+C to stop\n\n";

// Start PHP built-in server
passthru("php -S localhost:{$port} -t {$root}");
