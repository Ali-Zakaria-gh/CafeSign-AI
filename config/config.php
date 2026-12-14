<?php
/**
 * CafeSign - Base Configuration File
 *
 * This file contains default, safe configuration values.
 * Local/production overrides (such as database credentials) should be placed
 * in config.local.php which is ignored by version control.
 */

declare(strict_types=1);

$baseConfig = [
    // WARNING: DEMO_MODE bypasses login! MUST be false on any public hosting.
    'DEMO_MODE' => false,

    // Application settings
    'app' => [
        'name' => 'CafeSign',
        'env' => 'development', // 'development' or 'production'
        'debug' => true,          // Set false in production / InfinityFree
        'base_url' => '',            // Auto-detected if empty
        'timezone' => 'Asia/Riyadh',
    ],

    // Database defaults (standard XAMPP defaults; override in config/config.local.php)
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'dbname' => 'cafesign_db',
        'user' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    ],

    // Localization & Accessibility (English Only)
    'i18n' => [
        'default_lang' => 'en',
        'supported_langs' => ['en'],
        'rtl_langs' => [],
    ],

    // Cafe business settings (SRS configurable currency & demo values)
    'cafe' => [
        'currency' => 'SAR',
        'currency_ar' => 'ر.س',
        'demo_starting_balance' => 100.00,
        'tax_rate' => 0.00, // Optional VAT
    ],

    // Session settings
    'session' => [
        'name' => 'cafesign_session',
        'lifetime' => 7200, // 2 hours
        'path' => '/',
        'secure' => false, // set true when HTTPS is active
        'httponly' => true,
        'samesite' => 'Lax',
    ],
];

// Load local overrides if file exists
$localConfigFile = __DIR__ . '/config.local.php';
if (file_exists($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (is_array($localConfig)) {
        $baseConfig = array_replace_recursive($baseConfig, $localConfig);
    }
}

// Detect InfinityFree production hosting vs Local environment
$isInfinityFree = (
    strpos(__DIR__, 'infinityfree.com') !== false ||
    (isset($_SERVER['HTTP_HOST']) && str_contains($_SERVER['HTTP_HOST'], '42web.io')) ||
    (isset($_SERVER['SERVER_NAME']) && str_contains($_SERVER['SERVER_NAME'], '42web.io'))
);

if ($isInfinityFree) {
    $ifConfigFile = __DIR__ . '/config.infinityfree.php';
    if (file_exists($ifConfigFile)) {
        $ifConfig = require $ifConfigFile;
        if (is_array($ifConfig)) {
            $baseConfig = array_replace_recursive($baseConfig, $ifConfig);
        }
    }
}

return $baseConfig;
