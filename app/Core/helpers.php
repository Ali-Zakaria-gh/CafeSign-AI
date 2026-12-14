<?php
/**
 * CafeSign - Global Helper Functions
 */

declare(strict_types=1);

use App\Core\I18n;
use App\Core\Csrf;

if (!function_exists('__')) {
    /**
     * Translate string key
     */
    function __(string $key, array $params = []): string
    {
        return I18n::translate($key, $params);
    }
}

if (!function_exists('e')) {
    /**
     * Escape HTML output for XSS protection
     */
    function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Generate CSRF hidden input field
     */
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('format_price')) {
    /**
     * Format money string according to active currency & language
     */
    function format_price(float|string $amount): string
    {
        return I18n::formatPrice((float)$amount);
    }
}

if (!function_exists('base_path')) {
    /**
     * Detect the application base path (empty string at domain root, or '/subfolder')
     */
    function base_path(): string
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        if (php_sapi_name() === 'cli-server') {
            return $cached = '';
        }

        $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        $appRoot = realpath(__DIR__ . '/../..');
        if ($docRoot && $appRoot) {
            $docRootNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
            $appRootNorm = rtrim(str_replace('\\', '/', $appRoot), '/');
            if (str_starts_with(strtolower($appRootNorm), strtolower($docRootNorm))) {
                $rel = substr($appRootNorm, strlen($docRootNorm));
                return $cached = rtrim($rel, '/');
            }
        }

        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        if (str_ends_with($scriptName, '/index.php')) {
            return $cached = rtrim(substr($scriptName, 0, -strlen('/index.php')), '/');
        }

        return $cached = '';
    }
}

if (!function_exists('url')) {
    /**
     * Generate relative URL with basePath awareness
     */
    function url(string $path = ''): string
    {
        // If already an absolute URL (e.g. from HTTP_REFERER), return as-is
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return $path;
        }

        $base = base_path();
        $cleanPath = ltrim($path, '/');
        return ($base === '' ? '' : $base) . '/' . $cleanPath;
    }
}

if (!function_exists('icon')) {
    /**
     * Render a crisp inline SVG icon from the unified Icon set
     */
    function icon(string $name, int $size = 18, string $class = ''): string
    {
        return \App\Core\Icon::render($name, $size, $class);
    }
}

if (!function_exists('pluralize')) {
    /**
     * Format singular/plural count cleanly (e.g. "1 item", "2 items")
     */
    function pluralize(int $count, string $singular, ?string $plural = null): string
    {
        $word = ($count === 1) ? $singular : ($plural ?? ($singular . 's'));
        return $count . ' ' . $word;
    }
}

if (!function_exists('format_elapsed')) {
    /**
     * Format elapsed seconds humanly with urgency class (Issue #1)
     */
    function format_elapsed(int $seconds, bool $isTerminal = false): array
    {
        if ($isTerminal) {
            return ['label' => 'Completed', 'urgency' => 'done'];
        }
        $seconds = max(0, $seconds);
        if ($seconds >= 43200) { // > 12h
            return ['label' => 'Stale', 'urgency' => 'stale'];
        }
        $mins = (int)floor($seconds / 60);
        if ($mins < 1) {
            $label = 'Just now';
        } elseif ($mins < 60) {
            $label = $mins . ' min';
        } else {
            $hrs = (int)floor($mins / 60);
            $rem = $mins % 60;
            $label = $rem > 0 ? "{$hrs}h {$rem}m" : "{$hrs}h";
        }
        $urgency = ($mins >= 20) ? 'red' : (($mins >= 10) ? 'amber' : 'neutral');
        return ['label' => $label, 'urgency' => $urgency];
    }
}

if (!function_exists('format_friendly_date')) {
    /**
     * Format MySQL datetime into friendly localized Riyadh date (e.g. "23 Nov · 10:20 PM")
     */
    function format_friendly_date(?string $datetime): string
    {
        if (empty($datetime)) {
            return '—';
        }
        try {
            $tz = new \DateTimeZone('Asia/Riyadh');
            $dt = new \DateTimeImmutable($datetime, $tz);
            return $dt->format('j M · g:i A');
        } catch (\Throwable) {
            return (string)$datetime;
        }
    }
}

if (!function_exists('short_order_number')) {
    /**
     * Short display order number for dense cards (Issue #9)
     */
    function short_order_number(string $orderNumber): string
    {
        $clean = ltrim(trim($orderNumber), '#');
        if (preg_match('/^CS-\d+-([A-Z0-9]+)$/i', $clean, $m)) {
            return '#CS-' . strtoupper($m[1]);
        }
        return '#' . $clean;
    }
}

if (!function_exists('order_status_meta')) {
    /**
     * Single source of truth for order statuses across all audiences (Issue #8)
     */
    function order_status_meta(string $status, string $audience = 'customer'): array
    {
        $map = [
            'received' => [
                'customer' => 'Received · in queue',
                'kitchen'  => 'New',
                'cashier'  => 'Sent to kitchen',
                'admin'    => 'Received',
                'class'    => 'status-received',
                'icon'     => 'clock',
            ],
            'preparing' => [
                'customer' => 'Being prepared',
                'kitchen'  => 'Preparing',
                'cashier'  => 'Preparing',
                'admin'    => 'Preparing',
                'class'    => 'status-preparing',
                'icon'     => 'flame',
            ],
            'ready' => [
                'customer' => 'Ready for pickup!',
                'kitchen'  => 'Ready · waiting for handover',
                'cashier'  => 'Ready · deliver',
                'admin'    => 'Ready',
                'class'    => 'status-ready',
                'icon'     => 'bell',
            ],
            'completed' => [
                'customer' => 'Picked up',
                'kitchen'  => 'Completed',
                'cashier'  => 'Completed',
                'admin'    => 'Completed',
                'class'    => 'status-completed',
                'icon'     => 'check-circle',
            ],
            'cancelled' => [
                'customer' => 'Cancelled',
                'kitchen'  => 'Cancelled',
                'cashier'  => 'Cancelled',
                'admin'    => 'Cancelled',
                'class'    => 'status-cancelled',
                'icon'     => 'x-circle',
            ],
        ];
        $row = $map[$status] ?? $map['received'];
        return [
            'label' => $row[$audience] ?? $row['customer'],
            'class' => $row['class'],
            'icon'  => $row['icon'],
        ];
    }
}

if (!function_exists('humanize_asl_note')) {
    /**
     * Clean raw technical ASL notes into friendly human labels (Issue #4)
     */
    function humanize_asl_note(?string $notes): string
    {
        $raw = trim((string)$notes);
        if ($raw === '') {
            return '';
        }
        // Strip technical code tags like "ASL (code: VE)" or "ASL (chocolate + C)"
        $cleaned = preg_replace('/\bASL\s*\([^)]*\)/i', '', $raw);
        $cleaned = preg_replace('/Sign Language\s*\(ASL\)\s*:?/i', '', (string)$cleaned);
        $cleaned = preg_replace('/\s*\|\s*/', ' · ', trim((string)$cleaned, " \t\n\r\0\x0B|·"));
        $cleaned = trim((string)$cleaned, " \t\n\r\0\x0B·");
        return $cleaned;
    }
}

if (!function_exists('is_demo_mode')) {
    /**
     * Check whether Demo Role Switcher mode is enabled (always false on public hosting)
     */
    function is_demo_mode(): bool
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $config = require __DIR__ . '/../../config/config.php';
        return $cached = !empty($config['DEMO_MODE']) || !empty($config['app']['DEMO_MODE']);
    }
}
