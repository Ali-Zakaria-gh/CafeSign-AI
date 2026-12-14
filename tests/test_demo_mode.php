<?php
/**
 * CafeSign - Demo Role Switcher Automated Tests
 * Usage: php tests/test_demo_mode.php [base_url]
 */

declare(strict_types=1);

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8090', '/');
$passed = 0;
$failed = 0;

function dreq(string $url, string $cookieFile, string $method = 'GET', array $post = [], bool $follow = false): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_PROXY          => '',
        CURLOPT_TIMEOUT        => 10,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    $hs = (int)($info['header_size'] ?? 0);
    $hdr = substr((string)$raw, 0, $hs);
    $body = substr((string)$raw, $hs);
    $redir = $info['redirect_url'] ?? '';
    if ($redir === '' && preg_match('/^Location:\s*(.+)$/mi', $hdr, $m)) {
        $redir = trim($m[1]);
    }
    return ['status' => (int)($info['http_code'] ?? 0), 'body' => $body, 'redirect' => $redir];
}

function dcsrf(string $html): string
{
    if (preg_match('/name=["\']csrf_token["\']\s+value=["\']([a-f0-9]+)["\']/i', $html, $m)) {
        return $m[1];
    }
    return '';
}

function dok(bool $cond, string $name, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$name}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$name}" . ($detail !== '' ? " ({$detail})" : '') . "\n";
    }
}

echo "===================================================\n";
echo "CafeSign Demo Mode Test Suite ({$baseUrl})\n";
echo "===================================================\n";

$cookie = sys_get_temp_dir() . '/demo_test_' . uniqid() . '.txt';

// 1. Home page shows role forms and floating demo bar
$home = dreq($baseUrl . '/', $cookie);
$csrf = dcsrf($home['body']);
dok($home['status'] === 200 && str_contains($home['body'], 'demo-switcher-bar') && str_contains($home['body'], '/demo/login'), 'Home renders floating demo bar and /demo/login forms');
dok($csrf !== '', 'Home page provides CSRF token');

// 2. Reject GET /demo/login and invalid CSRF and invalid role
$getDemo = dreq($baseUrl . '/demo/login', $cookie);
dok($getDemo['status'] === 404, 'GET /demo/login returns 404');

$badCsrf = dreq($baseUrl . '/demo/login', $cookie, 'POST', ['csrf_token' => 'bad', 'role' => 'admin']);
dok($badCsrf['status'] === 302 && !str_contains($badCsrf['redirect'], '/admin'), 'POST /demo/login without valid CSRF is rejected');

$badRole = dreq($baseUrl . '/demo/login', $cookie, 'POST', ['csrf_token' => $csrf, 'role' => 'superadmin']);
dok($badRole['status'] === 403, 'POST /demo/login with non-whitelisted role returns 403');

// 3. Switch through all 4 roles and check permissions
$cCust = dreq($baseUrl . '/demo/login', $cookie, 'POST', ['csrf_token' => $csrf, 'role' => 'customer']);
dok($cCust['status'] === 302 && str_ends_with($cCust['redirect'], '/menu'), 'Demo customer redirects to /menu', $cCust['redirect']);

$cCash = dreq($baseUrl . '/demo/login', $cookie, 'POST', ['csrf_token' => $csrf, 'role' => 'cashier']);
dok($cCash['status'] === 302 && str_ends_with($cCash['redirect'], '/staff/cashier'), 'Demo cashier redirects to /staff/cashier', $cCash['redirect']);
$cashPage = dreq($baseUrl . '/staff/cashier', $cookie);
dok($cashPage['status'] === 200 && str_contains($cashPage['body'], 'Viewing as: Cashier'), 'Cashier screen opens with Viewing as: Cashier');
dok(dreq($baseUrl . '/admin', $cookie)['status'] === 403, 'Cashier cannot access /admin (403)');

$cKit = dreq($baseUrl . '/demo/login', $cookie, 'POST', ['csrf_token' => $csrf, 'role' => 'kitchen']);
dok($cKit['status'] === 302 && str_ends_with($cKit['redirect'], '/staff/kitchen'), 'Demo kitchen redirects to /staff/kitchen', $cKit['redirect']);
$kitPage = dreq($baseUrl . '/staff/kitchen', $cookie);
dok($kitPage['status'] === 200 && str_contains($kitPage['body'], 'Viewing as: Kitchen'), 'Kitchen screen opens with Viewing as: Kitchen');
dok(dreq($baseUrl . '/staff/cashier', $cookie)['status'] === 403, 'Kitchen cannot access /staff/cashier (403)');

$cAdm = dreq($baseUrl . '/demo/login', $cookie, 'POST', ['csrf_token' => $csrf, 'role' => 'admin']);
dok($cAdm['status'] === 302 && str_ends_with($cAdm['redirect'], '/admin'), 'Demo admin redirects to /admin', $cAdm['redirect']);
$admPage = dreq($baseUrl . '/admin', $cookie);
dok($admPage['status'] === 200 && str_contains($admPage['body'], 'Viewing as: Admin'), 'Admin screen opens with Viewing as: Admin');
dok(dreq($baseUrl . '/staff/cashier', $cookie)['status'] === 200, 'Admin can access /staff/cashier');
dok(dreq($baseUrl . '/staff/kitchen', $cookie)['status'] === 200, 'Admin can access /staff/kitchen');

// 4. Exit demo returns to guest
$exitRes = dreq($baseUrl . '/demo/exit', $cookie, 'POST', ['csrf_token' => $csrf]);
dok($exitRes['status'] === 302 && str_ends_with($exitRes['redirect'], '/'), 'POST /demo/exit redirects to /');
$afterExit = dreq($baseUrl . '/', $cookie);
dok(str_contains($afterExit['body'], 'Viewing as: Guest'), 'Session reverts to Guest after Exit demo');
dok(dreq($baseUrl . '/admin', $cookie)['status'] === 302, 'Guest cannot access /admin after Exit demo');

// 5. Normal /login still works
$loginPage = dreq($baseUrl . '/login', $cookie);
$lCsrf = dcsrf($loginPage['body']);
$normalLogin = dreq($baseUrl . '/login', $cookie, 'POST', ['csrf_token' => $lCsrf, 'email' => 'admin@cafesign.local', 'password' => 'admin123']);
dok($normalLogin['status'] === 302 && str_ends_with($normalLogin['redirect'], '/admin'), 'Normal /login with email+password still works');

// 6. Test DEMO_MODE = false behavior temporarily
$localCfgPath = __DIR__ . '/../config/config.local.php';
$origLocalCfg = file_get_contents($localCfgPath);
file_put_contents($localCfgPath, str_replace("'DEMO_MODE' => true", "'DEMO_MODE' => false", $origLocalCfg));

$offHome = dreq($baseUrl . '/', $cookie);
dok(!str_contains($offHome['body'], 'demo-switcher-bar'), 'Floating demo bar hidden when DEMO_MODE=false');
$offDemo = dreq($baseUrl . '/demo/login', $cookie, 'POST', ['csrf_token' => $lCsrf, 'role' => 'admin']);
dok($offDemo['status'] === 404, 'POST /demo/login returns 404 when DEMO_MODE=false');

// Restore DEMO_MODE = true
file_put_contents($localCfgPath, $origLocalCfg);
@unlink($cookie);

echo "\n===================================================\n";
echo "Demo Mode Summary: {$passed} Passed, {$failed} Failed\n";
echo "===================================================\n";
exit($failed > 0 ? 1 : 0);
