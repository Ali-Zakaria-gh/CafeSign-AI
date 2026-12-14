<?php
/**
 * CafeSign - Automated HTTP Smoke Crawler
 *
 * Crawls every route as guest, customer, cashier, kitchen, and admin
 * in both Arabic (ar) and English (en) using real HTTP sessions, cookies, and CSRF.
 *
 * Usage: php tests/smoke.php [base_url]
 * Default base_url: http://127.0.0.1:8090
 */

declare(strict_types=1);

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8090', '/');
$logFile = __DIR__ . '/../storage/logs/error.log';
$logSizeBefore = file_exists($logFile) ? filesize($logFile) : 0;

$passed = 0;
$failed = 0;
$findings = [];

function httpRequest(string $url, string $cookieFile, string $method = 'GET', array $postData = [], bool $followLocation = false): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => $followLocation,
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_PROXY          => '',
        CURLOPT_TIMEOUT        => 10,
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }

    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['status' => 0, 'headers' => '', 'body' => '', 'redirect' => '', 'error' => $err];
    }

    $headerSize = (int)($info['header_size'] ?? 0);
    $headers = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);
    $redirect = $info['redirect_url'] ?? '';
    if ($redirect === '' && preg_match('/^Location:\s*(.+)$/mi', $headers, $m)) {
        $redirect = trim($m[1]);
    }

    return [
        'status'   => (int)($info['http_code'] ?? 0),
        'headers'  => $headers,
        'body'     => $body,
        'redirect' => $redirect,
        'error'    => '',
    ];
}

function extractCsrf(string $html): ?string
{
    if (preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $html, $m)) {
        return $m[1];
    }
    return null;
}

function hasPhpError(string $body): ?string
{
    $patterns = [
        'Fatal error:',
        'Parse error:',
        'Warning:',
        'Notice:',
        'Deprecated:',
        'Uncaught ',
        'SQLSTATE[',
        'Debug Mode:',
    ];
    foreach ($patterns as $p) {
        if (str_contains($body, $p)) {
            return $p;
        }
    }
    return null;
}

function recordResult(bool $ok, string $label, string $detail = ''): void
{
    global $passed, $failed, $findings;
    if ($ok) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        $findings[] = "{$label} => {$detail}";
        echo "  [FAIL] {$label} ({$detail})\n";
    }
}

$roles = [
    'guest'    => null,
    'customer' => ['email' => 'customer@cafesign.local', 'password' => 'customer123', 'home' => '/'],
    'cashier'  => ['email' => 'cashier@cafesign.local',  'password' => 'cashier123',  'home' => '/staff/cashier'],
    'kitchen'  => ['email' => 'kitchen@cafesign.local',  'password' => 'kitchen123',  'home' => '/staff/kitchen'],
    'admin'    => ['email' => 'admin@cafesign.local',    'password' => 'admin123',    'home' => '/admin'],
];

// Expected HTTP statuses per route and role:
// 200 = OK, 302 = Redirect (e.g. unauth -> /login, empty cart -> /menu, logged in -> dashboard), 403 = Forbidden
$routeMatrix = [
    '/'                         => ['guest' => 200, 'customer' => 200, 'cashier' => 200, 'kitchen' => 200, 'admin' => 200],
    '/sign'                     => ['guest' => 200, 'customer' => 200, 'cashier' => 200, 'kitchen' => 200, 'admin' => 200],
    '/menu'                     => ['guest' => 200, 'customer' => 200, 'cashier' => 200, 'kitchen' => 200, 'admin' => 200],
    '/api/menu'                 => ['guest' => 200, 'customer' => 200, 'cashier' => 200, 'kitchen' => 200, 'admin' => 200],
    '/cart'                     => ['guest' => 200, 'customer' => 200, 'cashier' => 200, 'kitchen' => 200, 'admin' => 200],
    '/checkout'                 => ['guest' => 302, 'customer' => 302, 'cashier' => 302, 'kitchen' => 302, 'admin' => 302], // empty cart redirects to /menu
    '/orders/track'             => ['guest' => 200, 'customer' => 200, 'cashier' => 200, 'kitchen' => 200, 'admin' => 200],
    '/register'                 => ['guest' => 200, 'customer' => 302, 'cashier' => 302, 'kitchen' => 302, 'admin' => 302],
    '/login'                    => ['guest' => 200, 'customer' => 302, 'cashier' => 302, 'kitchen' => 302, 'admin' => 302],
    '/customer/orders'          => ['guest' => 302, 'customer' => 200, 'cashier' => 403, 'kitchen' => 403, 'admin' => 403],
    '/staff/cashier'            => ['guest' => 302, 'customer' => 403, 'cashier' => 200, 'kitchen' => 403, 'admin' => 200],
    '/staff/kitchen'            => ['guest' => 302, 'customer' => 403, 'cashier' => 403, 'kitchen' => 200, 'admin' => 200],
    '/api/staff/orders/poll'    => ['guest' => 403, 'customer' => 403, 'cashier' => 200, 'kitchen' => 200, 'admin' => 200],
    '/admin'                    => ['guest' => 302, 'customer' => 403, 'cashier' => 403, 'kitchen' => 403, 'admin' => 200],
    '/admin/menu'               => ['guest' => 302, 'customer' => 403, 'cashier' => 403, 'kitchen' => 403, 'admin' => 200],
    '/admin/staff'              => ['guest' => 302, 'customer' => 403, 'cashier' => 403, 'kitchen' => 403, 'admin' => 200],
    '/admin/reports'            => ['guest' => 302, 'customer' => 403, 'cashier' => 403, 'kitchen' => 403, 'admin' => 200],
    '/admin/reports/export.csv' => ['guest' => 302, 'customer' => 403, 'cashier' => 403, 'kitchen' => 403, 'admin' => 200],
    '/admin/vocabulary'         => ['guest' => 302, 'customer' => 403, 'cashier' => 403, 'kitchen' => 403, 'admin' => 200],
];

echo "===================================================\n";
echo "CafeSign HTTP Smoke Crawler ({$baseUrl})\n";
echo "===================================================\n";

foreach ($roles as $roleName => $creds) {
    $cookieFile = sys_get_temp_dir() . '/cafesign_smoke_' . $roleName . '_' . uniqid() . '.txt';
    echo "\n--- Role: {$roleName} ---\n";

    if ($creds !== null) {
        $loginPage = httpRequest($baseUrl . '/login', $cookieFile, 'GET');
        $csrf = extractCsrf($loginPage['body']);
        recordResult($csrf !== null, "{$roleName} GET /login has CSRF token", 'Missing csrf_token');

        $loginRes = httpRequest($baseUrl . '/login', $cookieFile, 'POST', [
            'csrf_token' => $csrf ?? '',
            'email'      => $creds['email'],
            'password'   => $creds['password'],
        ]);
        $loginOk = ($loginRes['status'] === 302 && str_contains($loginRes['redirect'], $creds['home']));
        recordResult($loginOk, "{$roleName} POST /login redirects to {$creds['home']}", "Got {$loginRes['status']} -> {$loginRes['redirect']}");
    }

    foreach (['ar', 'en'] as $lang) {
        $langRes = httpRequest($baseUrl . '/lang/' . $lang, $cookieFile, 'GET');
        recordResult($langRes['status'] === 302, "{$roleName} [{$lang}] switch lang", "Got {$langRes['status']}");

        foreach ($routeMatrix as $route => $expectedMap) {
            $expected = $expectedMap[$roleName];
            $res = httpRequest($baseUrl . $route, $cookieFile, 'GET');

            $phpErr = hasPhpError($res['body']);
            $brokenRedirect = str_contains($res['redirect'], 'http://127.0.0.1:8090/http') || str_contains($res['redirect'], '//http');

            $ok = ($res['status'] === $expected) && ($phpErr === null) && !$brokenRedirect;
            $detail = "expected={$expected}, got={$res['status']}";
            if ($phpErr !== null) {
                $detail .= ", PHP_ERROR='{$phpErr}'";
            }
            if ($brokenRedirect) {
                $detail .= ", BROKEN_REDIRECT='{$res['redirect']}'";
            }
            recordResult($ok, "{$roleName} [{$lang}] GET {$route}", $detail);
        }
    }

    @unlink($cookieFile);
}

// Check error.log growth
$logSizeAfter = file_exists($logFile) ? filesize($logFile) : 0;
$newLogBytes = $logSizeAfter - $logSizeBefore;
echo "\n--- Error Log Check ---\n";
if ($newLogBytes > 0) {
    $fh = fopen($logFile, 'rb');
    fseek($fh, $logSizeBefore);
    $newLogs = fread($fh, $newLogBytes);
    fclose($fh);
    recordResult(false, "storage/logs/error.log had 0 new entries", "Added {$newLogBytes} bytes:\n{$newLogs}");
} else {
    recordResult(true, "storage/logs/error.log had 0 new entries");
}

echo "\n===================================================\n";
echo "Smoke Summary: {$passed} Passed, {$failed} Failed\n";
echo "===================================================\n";

if ($failed > 0) {
    echo "\nFailures:\n";
    foreach ($findings as $f) {
        echo " - {$f}\n";
    }
    exit(1);
}
exit(0);
