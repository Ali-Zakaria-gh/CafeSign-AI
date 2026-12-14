<?php
/**
 * CafeSign - Standalone Automated Test Suite
 *
 * Runs without Composer or PHPUnit dependencies.
 * Run via: php tests/run_tests.php
 */

declare(strict_types=1);

// Register autoloader & helpers
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    $len = strlen($prefix);

    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

require_once __DIR__ . '/../app/Core/helpers.php';

use App\Core\Session;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\I18n;
use App\Core\Database;

class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];

    public function assert(bool $condition, string $testName, string $message = ''): void
    {
        if ($condition) {
            $this->passed++;
            echo "  [\033[32mPASS\033[0m] {$testName}\n";
        } else {
            $this->failed++;
            $detail = $message ? " - {$message}" : '';
            $this->failures[] = "{$testName}{$detail}";
            echo "  [\033[31mFAIL\033[0m] {$testName}{$detail}\n";
        }
    }

    public function summary(): int
    {
        echo "\n===================================================\n";
        echo "Test Results: {$this->passed} Passed, {$this->failed} Failed\n";
        if ($this->failed > 0) {
            echo "Failures:\n";
            foreach ($this->failures as $f) {
                echo "  - {$f}\n";
            }
            return 1;
        }
        echo "\033[32mAll test assertions passed successfully!\033[0m\n";
        return 0;
    }
}

$runner = new TestRunner();
echo "Running CafeSign Core Test Suite...\n\n";

// -------------------------------------------------------------
// Test 1: Configuration Loading
// -------------------------------------------------------------
echo "[1] Testing Configuration Loader...\n";
$config = require __DIR__ . '/../config/config.php';
$runner->assert(is_array($config), 'Config loads as array');
$runner->assert(isset($config['db']['dbname']), 'Config contains database name');
$runner->assert(($config['cafe']['currency'] ?? '') === 'SAR', 'Currency defaults to SAR');
$runner->assert(in_array('ar', $config['i18n']['supported_langs'] ?? []), 'Arabic is in supported languages');

// -------------------------------------------------------------
// Test 2: Password Hashing & Verification
// -------------------------------------------------------------
echo "\n[2] Testing Password Hashing & Verification...\n";
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
$runner->assert(password_verify('admin123', $hash), 'Correct password verifies successfully');
$runner->assert(!password_verify('wrongpass', $hash), 'Incorrect password is rejected');

// -------------------------------------------------------------
// Test 3: I18n Translation & RTL Engine
// -------------------------------------------------------------
echo "\n[3] Testing Localization & RTL Detection...\n";
I18n::setLocale('ar');
$runner->assert(I18n::getLocale() === 'ar', 'Active locale set to Arabic');
$runner->assert(I18n::isRtl() === true, 'Arabic direction is RTL');
$runner->assert(I18n::dir() === 'rtl', 'dir() returns "rtl" for Arabic');
$runner->assert(__('app_name') === 'كافيه ساين', 'Arabic string translation matches dictionary');

I18n::setLocale('en');
$runner->assert(I18n::getLocale() === 'en', 'Active locale set to English');
$runner->assert(I18n::isRtl() === false, 'English direction is LTR');
$runner->assert(I18n::dir() === 'ltr', 'dir() returns "ltr" for English');
$runner->assert(__('app_name') === 'CafeSign', 'English string translation matches dictionary');

// Placeholder substitution test
$translated = __('footer_copy', ['year' => '2026']);
$runner->assert(str_contains($translated, '2026'), 'Translation handles parameter replacement (:year)');

// Price formatting
$priceEn = I18n::formatPrice(25.5);
$runner->assert(str_contains($priceEn, '25.50') && str_contains($priceEn, 'SAR'), 'Price formatting in English includes SAR');

I18n::setLocale('ar');
$priceAr = I18n::formatPrice(25.5);
$runner->assert(str_contains($priceAr, '25.50') && str_contains($priceAr, 'ر.س'), 'Price formatting in Arabic includes ر.س');

// -------------------------------------------------------------
// Test 4: CSRF Token Generation & Validation
// -------------------------------------------------------------
echo "\n[4] Testing CSRF Token Security...\n";
$token1 = Csrf::getToken();
$runner->assert(!empty($token1) && strlen($token1) === 64, 'CSRF token is 64-char hex string (256 bits)');
$runner->assert(Csrf::validate($token1), 'Generated CSRF token validates against session');
$runner->assert(!Csrf::validate('invalid_token_12345'), 'Malformed CSRF token is rejected');
$runner->assert(!Csrf::validate(null), 'Null CSRF token is rejected');

$field = Csrf::field();
$runner->assert(str_contains($field, '<input type="hidden" name="csrf_token"'), 'csrf_field() renders hidden HTML input');

// -------------------------------------------------------------
// Test 5: Role-Based Authorization Guard Logic
// -------------------------------------------------------------
echo "\n[5] Testing Role Guard & Session State...\n";
Session::start();
Session::set('_auth_user', [
    'id'    => 2,
    'name'  => 'Test Cashier',
    'email' => 'cashier@cafesign.local',
    'role'  => 'cashier',
]);

$runner->assert(Auth::check() === true, 'Auth::check() is true for logged in staff');
$runner->assert(Auth::role() === 'cashier', 'Auth::role() returns cashier');
$runner->assert(Auth::hasRole('cashier') === true, 'Auth::hasRole("cashier") is true');
$runner->assert(Auth::hasRole(['cashier', 'admin']) === true, 'Auth::hasRole(["cashier", "admin"]) matches cashier');
$runner->assert(Auth::hasRole('admin') === false, 'Cashier does NOT have admin role');
$runner->assert(Auth::hasRole('kitchen') === false, 'Cashier does NOT have kitchen role');

Auth::logout();
$runner->assert(Auth::check() === false, 'Auth::check() is false after logout');
$runner->assert(Auth::isGuest() === true, 'Unauthenticated user is recognized as guest');

$guest = Auth::guest();
$runner->assert(($guest['demo_balance'] ?? 0) > 0, 'Guest user has simulated demo balance');

// -------------------------------------------------------------
// Test 6: Database Connection Check
// -------------------------------------------------------------
echo "\n[6] Testing Database Connection (PDO)...\n";
try {
    $db = Database::getConnection();
    $runner->assert($db instanceof PDO, 'Database connection established successfully');
    $stmt = $db->query('SELECT 1 AS alive');
    $row = $stmt->fetch();
    $runner->assert((int)($row['alive'] ?? 0) === 1, 'Database execute test query successful');
} catch (Throwable $e) {
    echo "  [\033[33mINFO\033[0m] Database connection notice: " . $e->getMessage() . "\n";
    echo "         (Note: If MySQL is not currently running in XAMPP, start MySQL service to test live DB)\n";
}

// -------------------------------------------------------------
// Test 7: Output Escaping (XSS Prevention)
// -------------------------------------------------------------
echo "\n[7] Testing HTML Escaping (e() helper)...\n";
$dangerousInput = '<script>alert("xss")</script>';
$escaped = e($dangerousInput);
$runner->assert(!str_contains($escaped, '<script>'), 'Script tag is sanitized');
$runner->assert(str_contains($escaped, '&lt;script&gt;'), 'Special characters are converted to HTML entities');

exit($runner->summary());
