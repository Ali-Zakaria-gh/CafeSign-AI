<?php
/**
 * CafeSign - View Renderer with Layout Support
 */

declare(strict_types=1);

namespace App\Core;

class View
{
    /**
     * Render a view wrapped in a specified layout
     *
     * @param string $viewPath Relative view path without .php (e.g. 'home/index')
     * @param array $data Variables to expose to the view and layout
     * @param string|null $layout Layout name in Views/layouts/ (e.g. 'customer', 'staff', 'admin') or null
     */
    public static function render(string $viewPath, array $data = [], ?string $layout = 'customer'): void
    {
        // Extract data for local view scope
        extract($data, EXTR_SKIP);

        $viewFile = __DIR__ . '/../Views/' . $viewPath . '.php';
        if (!file_exists($viewFile)) {
            throw new \RuntimeException("View file not found: {$viewPath}");
        }

        // Render view content into buffer
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // If no layout is requested, output content directly
        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = __DIR__ . '/../Views/layouts/' . $layout . '.php';
        if (!file_exists($layoutFile)) {
            throw new \RuntimeException("Layout file not found: {$layout}");
        }

        require $layoutFile;
    }
}
