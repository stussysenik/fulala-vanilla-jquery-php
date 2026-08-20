<?php
/**
 * Application Configuration
 * Single source of truth for all settings
 */

return [
    'app' => [
        'name' => 'Fulala Platform',
        'env' => $_ENV['FULALA_ENV'] ?? 'development',
        'debug' => ($_ENV['FULALA_ENV'] ?? 'development') === 'development',
        'url' => $_ENV['FULALA_URL'] ?? 'http://localhost:8080',
        'timezone' => 'UTC',
    ],
    
    'db' => [
        'path' => __DIR__ . '/../data/databases/fulala.db',
    ],

    'auth' => [
        'session_lifetime' => 86400 * 7, // 7 days
        'hash_cost' => 12,
    ],

    'canvas' => [
        'autosave_interval' => 5000, // ms
        'max_elements_per_page' => 500,
        'supported_types' => ['text', 'image', 'shape', 'link', 'embed', 'code'],
    ],

    'sites' => [
        'blog' => ['enabled' => true, 'route' => '/blog'],
        'wiki' => ['enabled' => true, 'route' => '/wiki'],
        'forum' => ['enabled' => true, 'route' => '/forum'],
        'canvas' => ['enabled' => true, 'route' => '/canvas'],
    ],
];
