<?php
/**
 * CafeSign - HTTP Request Wrapper
 */

declare(strict_types=1);

namespace App\Core;

class Request
{
    /**
     * Get HTTP request method (GET, POST, etc.)
     * Treats HEAD as GET for router dispatching.
     */
    public static function method(): string
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        return $method === 'HEAD' ? 'GET' : $method;
    }

    /**
     * Check if method is POST
     */
    public static function isPost(): bool
    {
        return self::method() === 'POST';
    }

    /**
     * Check if method is GET
     */
    public static function isGet(): bool
    {
        return self::method() === 'GET';
    }

    /**
     * Check if request was sent via AJAX / fetch
     */
    public static function isAjax(): bool
    {
        return (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json'));
    }

    /**
     * Get clean normalized URI path relative to app root
     */
    public static function uri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';

        // Strip subfolder if installed in a subfolder like /Cafe/
        $baseFolder = function_exists('base_path') ? base_path() : '';

        if ($baseFolder !== '' && str_starts_with($path, $baseFolder)) {
            $path = substr($path, strlen($baseFolder));
        }

        $path = '/' . trim($path, '/');
        return $path === '' ? '/' : $path;
    }

    /**
     * Get request parameter from POST or GET
     */
    public static function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    /**
     * Retrieve all input data
     */
    public static function all(): array
    {
        return array_merge($_GET, $_POST);
    }
}
