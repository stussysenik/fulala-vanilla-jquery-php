<?php
/**
 * Component — Server-side rendering engine
 * Renders PHP templates with data. No template engine needed.
 */

namespace Fulala\Core
{
    class Component
    {
        private static string $layout = 'layout';
        private static array $sections = [];
        private static string $currentSection = '';

        public static function render(string $view, array $data = []): void
        {
            $content = self::view($view, $data);
            $layout = self::$layout;
            
            // Extract data for layout
            extract($data, EXTR_SKIP);
            $flash = Response::getFlash();
            $auth = $data['auth'] ?? null;
            
            // Render inside layout
            $layoutFile = __DIR__ . "/../templates/{$layout}.php";
            if (file_exists($layoutFile)) {
                require $layoutFile;
            } else {
                echo $content;
            }
        }

        public static function view(string $view, array $data = []): string
        {
            $file = __DIR__ . "/../templates/{$view}.php";
            if (!file_exists($file)) {
                return "<p>View not found: {$view}</p>";
            }

            extract($data, EXTR_SKIP);
            ob_start();
            require $file;
            return ob_get_clean();
        }

        public static function partial(string $name, array $data = []): void
        {
            extract($data, EXTR_SKIP);
            $file = __DIR__ . "/../templates/partials/{$name}.php";
            if (file_exists($file)) {
                require $file;
            }
        }

        public static function component(string $name, array $data = []): void
        {
            extract($data, EXTR_SKIP);
            $file = __DIR__ . "/../templates/components/{$name}.php";
            if (file_exists($file)) {
                require $file;
            }
        }

        public static function setLayout(string $layout): void
        {
            self::$layout = $layout;
        }

        public static function escape(string $str): string
        {
            return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    }

    /**
     * Helper function for escaping in templates
     */
    function e(string $str): string
    {
        return Component::escape($str);
    }
}
