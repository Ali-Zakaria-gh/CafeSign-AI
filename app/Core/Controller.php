<?php
/**
 * CafeSign - Base Controller
 */

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /**
     * Render a view file with an optional layout
     */
    protected function render(string $viewPath, array $data = [], ?string $layout = 'customer'): void
    {
        View::render($viewPath, $data, $layout);
    }

    /**
     * Send standard JSON response {ok: bool, data: mixed, error: string|null}
     */
    protected function json(mixed $data = null, int $statusCode = 200, ?string $error = null): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');

        $payload = [
            'ok'    => ($statusCode >= 200 && $statusCode < 300) && ($error === null),
            'data'  => $data,
            'error' => $error,
        ];

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Redirect to a given URL
     */
    protected function redirect(string $path): void
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            header('Location: ' . $path);
        } else {
            header('Location: ' . url($path));
        }
        exit;
    }

    /**
     * Validate CSRF token from POST request or fail with friendly error
     */
    protected function validateCsrf(): void
    {
        $token = Request::input('csrf_token');
        if (!Csrf::validate($token)) {
            Session::setFlash('error', __('csrf_error'));
            $referer = $_SERVER['HTTP_REFERER'] ?? url('/');
            header('Location: ' . $referer);
            exit;
        }
    }
}
