#!/usr/bin/env php
<?php
/**
 * Fulala Platform — Migration Runner
 * 
 * Usage: php scripts/migrate.php [rollback|status]
 * 
 * levelsio style: single PHP script, no library, just SQL files.
 */

declare(strict_types=1);

$dbPath = __DIR__ . '/../data/databases/fulala.db';
$migrationsDir = __DIR__ . '/../data/migrations';

// Ensure database directory exists
if (!is_dir(dirname($dbPath))) {
    mkdir(dirname($dbPath), 0755, true);
}

// Connect
$pdo = new PDO("sqlite:{$dbPath}");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec("PRAGMA foreign_keys = ON");

// Create migrations tracking table
$pdo->exec("
    CREATE TABLE IF NOT EXISTS migrations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        filename TEXT NOT NULL UNIQUE,
        applied_at TEXT NOT NULL DEFAULT (datetime('now'))
    )
");

// Get applied migrations
$applied = $pdo->query("SELECT filename FROM migrations")->fetchAll(PDO::FETCH_COLUMN);

// Get available migration files
$files = glob("{$migrationsDir}/*.sql");
sort($files);

$command = $argv[1] ?? 'up';

switch ($command) {
    case 'up':
        foreach ($files as $file) {
            $filename = basename($file);
            if (in_array($filename, $applied)) {
                echo "  ✓ {$filename} (already applied)\n";
                continue;
            }
            
            echo "  → {$filename}... ";
            $sql = file_get_contents($file);
            
            try {
                $pdo->exec($sql);
                $stmt = $pdo->prepare("INSERT INTO migrations (filename) VALUES (?)");
                $stmt->execute([$filename]);
                echo "done ✓\n";
            } catch (PDOException $e) {
                echo "FAILED: " . $e->getMessage() . "\n";
                exit(1);
            }
        }
        echo "\nAll migrations applied.\n";
        break;
        
    case 'rollback':
        if (empty($applied)) {
            echo "No migrations to roll back.\n";
            exit(0);
        }
        
        $last = end($applied);
        $file = "{$migrationsDir}/{$last}";
        
        if (file_exists($file)) {
            echo "Rolling back: {$last}\n";
            // For a proper rollback, you'd need down migrations
            // For now, we just remove the tracking entry
            // (levelsio style: manual rollback, no magic)
            echo "Note: SQLite doesn't support DROP TABLE IF EXISTS in all cases.\n";
            echo "Manual rollback may be required. Check: {$file}\n";
        }
        
        $stmt = $pdo->prepare("DELETE FROM migrations WHERE filename = ?");
        $stmt->execute([$last]);
        echo "Migration record removed.\n";
        break;
        
    case 'status':
        echo "\nMigration Status\n";
        echo str_repeat('─', 50) . "\n";
        
        foreach ($files as $file) {
            $filename = basename($file);
            $status = in_array($filename, $applied) ? '✓ applied' : '○ pending';
            echo "  {$status}  {$filename}\n";
        }
        echo "\n";
        echo "Applied: " . count($applied) . " / " . count($files) . "\n";
        break;
        
    default:
        echo "Usage: php migrate.php [up|rollback|status]\n";
        exit(1);
}
