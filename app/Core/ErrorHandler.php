<?php
/**
 * CafeSign - Central Error & Exception Handler
 * Logs errors internally and prevents stack trace leakage to clients.
 */

declare(strict_types=1);

namespace App\Core;

use Throwable;

class ErrorHandler
{
    public static function register(): void
    {
        error_reporting(E_ALL);
        $config = @include __DIR__ . '/../../config/config.php';
        $isDebug = (bool)($config['app']['debug'] ?? false);
        @ini_set('display_errors', $isDebug ? '1' : '0');
        @ini_set('display_startup_errors', $isDebug ? '1' : '0');
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
    }

    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        self::log("Error [{$severity}]: {$message} in {$file}:{$line}");
        $config = @include __DIR__ . '/../../config/config.php';
        $isDebug = (bool)($config['app']['debug'] ?? false);
        return !$isDebug;
    }

    public static function handleException(Throwable $e): void
    {
        $config = @include __DIR__ . '/../../config/config.php';
        $isDebug = $config['app']['debug'] ?? false;

        self::log("Exception [" . get_class($e) . "]: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());

        http_response_code(500);

        if (Request::isAjax()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'    => false,
                'data'  => null,
                'error' => $isDebug ? $e->getMessage() : 'An internal server error occurred.',
            ]);
            exit;
        }

        // Render clean HTML error page
        ?>
        <!DOCTYPE html>
        <html lang="en" dir="ltr">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Server Error - CafeSign</title>
            <style>
                body { font-family: system-ui, -apple-system, sans-serif; background: #faf8f5; color: #2c2523; padding: 2rem; display: flex; align-items: center; justify-content: center; min-height: 80vh; text-align: center; }
                .box { background: #fff; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); max-width: 500px; width: 100%; border-top: 4px solid #c97a3e; }
                h1 { font-size: 1.5rem; margin-bottom: 0.75rem; color: #9c3b1e; }
                p { color: #6e645e; line-height: 1.6; }
                a { display: inline-block; margin-top: 1.25rem; background: #c97a3e; color: #fff; text-decoration: none; padding: 0.65rem 1.25rem; border-radius: 6px; font-weight: 600; }
                .debug { margin-top: 1rem; text-align: left; direction: ltr; font-family: monospace; font-size: 0.8rem; background: #f4efe9; padding: 0.75rem; border-radius: 6px; overflow-x: auto; color: #842029; }
            </style>
        </head>
        <body>
            <div class="box">
                <h1>Sorry, an unexpected error occurred</h1>
                <p>The error details have been logged internally. Please return to the home page and try again.</p>
                <?php if ($isDebug): ?>
                    <div class="debug">
                        <strong>Debug Mode:</strong> <?= htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') ?><br>
                        <em><?= htmlspecialchars($e->getFile() . ':' . $e->getLine(), ENT_QUOTES, 'UTF-8') ?></em>
                    </div>
                <?php endif; ?>
                <a href="<?= htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') ?>">Return to Home</a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }

    private static function log(string $message): void
    {
        $logDir = __DIR__ . '/../../storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $logFile = $logDir . '/error.log';
        $timestamp = date('Y-m-d H:i:s');
        @file_put_contents($logFile, "[{$timestamp}] {$message}\n", FILE_APPEND);
    }
}
