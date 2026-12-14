<?php
/**
 * CafeSign - URL Router with Role Guard Middleware
 */

declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    /**
     * Register a GET route
     */
    public function get(string $path, array|callable $handler, string|array|null $roles = null): void
    {
        $this->addRoute('GET', $path, $handler, $roles);
    }

    /**
     * Register a POST route
     */
    public function post(string $path, array|callable $handler, string|array|null $roles = null): void
    {
        $this->addRoute('POST', $path, $handler, $roles);
    }

    private function addRoute(string $method, string $path, array|callable $handler, string|array|null $roles): void
    {
        $pattern = '#^' . preg_replace('#\{([a-zA-Z0-9_]+)\}#', '(?P<$1>[^/]+)', rtrim($path, '/')) . '/?$#';
        if ($path === '/') {
            $pattern = '#^/?$#';
        }

        $this->routes[] = [
            'method'  => $method,
            'path'    => $path,
            'pattern' => $pattern,
            'handler' => $handler,
            'roles'   => $roles,
        ];
    }

    /**
     * Dispatch the current request
     */
    public function dispatch(): void
    {
        $currentMethod = Request::method();
        $currentUri    = Request::uri();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $currentMethod) {
                continue;
            }

            if (preg_match($route['pattern'], $currentUri, $matches)) {
                // Role check middleware
                if (!empty($route['roles'])) {
                    Auth::requireRole($route['roles']);
                }

                // Filter named parameters from regex matches and pass as positional arguments
                $params = array_values(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));

                $handler = $route['handler'];
                if (is_callable($handler)) {
                    call_user_func_array($handler, $params);
                    return;
                }

                if (is_array($handler) && count($handler) === 2) {
                    [$class, $action] = $handler;
                    if (!class_exists($class)) {
                        throw new \RuntimeException("Route matched [{$route['method']} {$route['path']}], but Controller class '{$class}' was not found. Please ensure that the controller file exists on the server.");
                    }
                    $controller = new $class();
                    if (!method_exists($controller, $action)) {
                        throw new \RuntimeException("Route matched [{$route['method']} {$route['path']}], but Action method '{$action}()' was not found in '{$class}'.");
                    }
                    call_user_func_array([$controller, $action], $params);
                    return;
                }
            }
        }

        // No matching route found -> 404
        http_response_code(404);
        $debugRouteInfo = [
            'method'     => $currentMethod,
            'uri'        => $currentUri,
            'raw_uri'    => $_SERVER['REQUEST_URI'] ?? '',
            'routes_cnt' => count($this->routes),
        ];
        require __DIR__ . '/../Views/errors/404.php';
    }
}
