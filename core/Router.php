<?php
/**
 * Router — Single-file routing with regex support
 * Converts /blog/(\d+) patterns to regex with named captures.
 */

namespace Fulala\Core;

class Router
{
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function put(string $pattern, callable $handler): void
    {
        $this->add('PUT', $pattern, $handler);
    }

    public function delete(string $pattern, callable $handler): void
    {
        $this->add('DELETE', $pattern, $handler);
    }

    private function add(string $method, string $pattern, callable $handler): void
    {
        // Convert route patterns like (\d+), (\w+), ([^/]+) to named captures
        $paramIndex = 0;
        $regex = preg_replace_callback('/\(([^)]+)\)/', function($matches) use (&$paramIndex) {
            $type = $matches[1];
            $name = 'p' . $paramIndex++;
            return match($type) {
                '\d+' => "(?P<{$name}>\d+)",
                '\w+' => "(?P<{$name}>\w+)",
                default => "(?P<{$name}>[^/]+)",
            };
        }, $pattern);
        
        $regex = '#^' . $regex . '$#';
        
        $this->routes[] = [
            'method' => $method,
            'regex' => $regex,
            'handler' => $handler,
            'paramCount' => $paramIndex,
        ];
    }

    public function dispatch(string $uri, string $method): void
    {
        // Strip query string
        $uri = parse_url($uri, PHP_URL_PATH) ?? '/';
        $uri = rtrim($uri, '/') ?: '/';

        // Method override for HTML forms
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            if (!preg_match($route['regex'], $uri, $matches)) continue;

            // Extract only named params in order
            $params = [];
            for ($i = 0; $i < $route['paramCount']; $i++) {
                $key = 'p' . $i;
                if (isset($matches[$key])) {
                    $params[] = $matches[$key];
                }
            }

            call_user_func_array($route['handler'], $params);
            return;
        }

        http_response_code(404);
        header('Content-Type: text/html');
        echo "<!DOCTYPE html><html><head><title>404 — Fulala</title>
        <style>body{font-family:system-ui;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#f8fafc}
        div{text-align:center}h1{font-size:4rem;margin:0;color:#6366f1}p{color:#64748b}</style></head>
        <body><div><h1>404</h1><p>No route matches <code>{$method} {$uri}</code></p>
        <a href='/' style='color:#6366f1'>← Back to Dashboard</a></div></body></html>";
    }
}
