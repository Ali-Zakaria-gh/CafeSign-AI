<?php
/**
 * CafeSign - Automated End-to-End Flow Verification (Section 4)
 *
 * Tests guest checkout, balance/cash/insufficient balance, guest token security,
 * re-order, language persistence, CSRF friendly error, login rate limiting,
 * staff polling (lightweight ?v=), server-enforced status transitions,
 * admin category/menu CRUD, image upload security, and UTF-8 BOM CSV export.
 *
 * Usage: php tests/e2e.php [base_url]
 */

declare(strict_types=1);

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8090', '/');
$logFile = __DIR__ . '/../storage/logs/error.log';
$logSizeBefore = file_exists($logFile) ? filesize($logFile) : 0;

$passed = 0;
$failed = 0;

function req(
    string $url,
    string $cookieFile,
    string $method = 'GET',
    array $postData = [],
    bool $followLocation = false,
    array $headers = []
): array {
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
    if (!empty($headers)) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    }

    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['status' => 0, 'headers' => '', 'body' => '', 'redirect' => '', 'error' => $err];
    }
    $hs = (int)($info['header_size'] ?? 0);
    $hdr = substr($raw, 0, $hs);
    $body = substr($raw, $hs);
    $redir = $info['redirect_url'] ?? '';
    if ($redir === '' && preg_match('/^Location:\s*(.+)$/mi', $hdr, $m)) {
        $redir = trim($m[1]);
    }
    return ['status' => (int)($info['http_code'] ?? 0), 'headers' => $hdr, 'body' => $body, 'redirect' => $redir, 'error' => ''];
}

function getCsrf(string $html): ?string
{
    if (preg_match('/name=["\']csrf_token["\']\s+value=["\']([a-f0-9]+)["\']/i', $html, $m)) {
        return $m[1];
    }
    return null;
}

function assertOk(bool $cond, string $name, string $detail = ''): void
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

function loginAs(string $baseUrl, string $cookieFile, string $email, string $password): bool
{
    $p = req($baseUrl . '/login', $cookieFile);
    $csrf = getCsrf($p['body']);
    if (!$csrf) return false;
    $res = req($baseUrl . '/login', $cookieFile, 'POST', [
        'csrf_token' => $csrf,
        'email'      => $email,
        'password'   => $password,
    ]);
    return $res['status'] === 302 && !str_contains($res['redirect'], '/login');
}

echo "===================================================\n";
echo "CafeSign End-to-End Test Suite ({$baseUrl})\n";
echo "===================================================\n";

// 1. English-only mode persists
echo "\n--- 1. English-Only Mode ---\n";
$cGuest = sys_get_temp_dir() . '/e2e_guest_' . uniqid() . '.txt';
req($baseUrl . '/lang/en', $cGuest);
$homeEn = req($baseUrl . '/', $cGuest);
assertOk(str_contains($homeEn['body'], 'dir="ltr"'), 'Site renders LTR English on /');
req($baseUrl . '/lang/ar', $cGuest);
$homeAr = req($baseUrl . '/', $cGuest);
assertOk(str_contains($homeAr['body'], 'dir="ltr"'), 'Site stays English LTR even if /lang/ar requested');

// 2. CSRF Failure Friendly Error
echo "\n--- 2. CSRF Friendly Error ---\n";
$csrfFail = req($baseUrl . '/login', $cGuest, 'POST', [
    'csrf_token' => 'invalid_token_123',
    'email'      => 'admin@cafesign.local',
    'password'   => 'wrong',
], true);
assertOk($csrfFail['status'] === 200 && (str_contains($csrfFail['body'], 'انتهت') || str_contains(strtolower($csrfFail['body']), 'security') || str_contains(strtolower($csrfFail['body']), 'csrf') || str_contains($csrfFail['body'], 'alert')), 'CSRF failure redirects with friendly error');

// 3. Guest Browse, Customize, Cart, Balance Checkout, Token Security
echo "\n--- 3. Guest Order & Token Security ---\n";
$menuJson = json_decode(req($baseUrl . '/api/menu', $cGuest)['body'], true);
assertOk(($menuJson['ok'] ?? false) === true && !empty($menuJson['data']), 'GET /api/menu returns items');
$item = $menuJson['data'][0] ?? ['id' => 1];
$itemId = (int)$item['id'];

$menuHtml = req($baseUrl . '/menu', $cGuest);
$csrf = getCsrf($menuHtml['body']);
assertOk($csrf !== null, 'Menu page has CSRF token');

$addRes = req($baseUrl . '/cart/add', $cGuest, 'POST', [
    'csrf_token' => $csrf,
    'item_id'    => (string)$itemId,
    'quantity'   => '1',
    'notes'      => 'E2E test note',
]);
assertOk($addRes['status'] === 200 || $addRes['status'] === 302, 'Add item to cart');

$checkoutPage = req($baseUrl . '/checkout', $cGuest);
assertOk($checkoutPage['status'] === 200, 'GET /checkout accessible with non-empty cart');
$checkoutCsrf = getCsrf($checkoutPage['body']);

$submitBal = req($baseUrl . '/checkout/submit', $cGuest, 'POST', [
    'csrf_token'     => $checkoutCsrf ?? '',
    'order_type'     => 'pickup',
    'payment_method' => 'demo_balance',
    'notes'          => 'E2E balance order',
]);
assertOk($submitBal['status'] === 302 && preg_match('#/order/([0-9]+|CS-[A-Z0-9-]+)\?token=([a-f0-9]+)#', $submitBal['redirect'], $om), 'Balance order redirects to receipt with guest token', $submitBal['redirect']);
$orderNum1 = $om[1] ?? '';
$orderTok1 = $om[2] ?? '';

// Guest token security (tested from a separate attacker session)
$cAttacker = sys_get_temp_dir() . '/e2e_attacker_' . uniqid() . '.txt';
$noTok = req($baseUrl . '/order/' . $orderNum1, $cAttacker);
assertOk($noTok['status'] === 403, 'GET /order/{num} without token returns 403', 'HTTP ' . $noTok['status']);
$badTok = req($baseUrl . '/order/' . $orderNum1 . '?token=deadbeef', $cAttacker);
assertOk($badTok['status'] === 403, 'GET /order/{num} with wrong token returns 403', 'HTTP ' . $badTok['status']);
$badApiTok = req($baseUrl . '/api/order/status/' . $orderNum1 . '?token=deadbeef', $cAttacker);
assertOk($badApiTok['status'] === 403, 'GET /api/order/status/{num} with wrong token returns 403', 'HTTP ' . $badApiTok['status']);
@unlink($cAttacker);

$goodRec = req($baseUrl . '/order/' . $orderNum1 . '?token=' . $orderTok1, $cGuest);
assertOk($goodRec['status'] === 200, 'GET /order/{num} with valid token returns 200');
$status1 = json_decode(req($baseUrl . '/api/order/status/' . $orderNum1 . '?token=' . $orderTok1, $cGuest)['body'], true);
assertOk(($status1['ok'] ?? false) === true && ($status1['data']['status'] ?? '') === 'received', 'Order status API returns ok:true & status:received');

// 4. Insufficient Balance
echo "\n--- 4. Insufficient Balance ---\n";
$menuPage2 = req($baseUrl . '/menu', $cGuest);
$csrf2 = getCsrf($menuPage2['body']);
req($baseUrl . '/cart/add', $cGuest, 'POST', [
    'csrf_token' => $csrf2 ?? '',
    'item_id'    => (string)$itemId,
    'quantity'   => '50', // exceeds 100 SAR demo balance
]);
$co2 = req($baseUrl . '/checkout', $cGuest);
$co2Csrf = getCsrf($co2['body']);
$failBal = req($baseUrl . '/checkout/submit', $cGuest, 'POST', [
    'csrf_token'     => $co2Csrf ?? '',
    'order_type'     => 'pickup',
    'payment_method' => 'demo_balance',
]);
assertOk($failBal['status'] === 302 && str_contains($failBal['redirect'], '/checkout'), 'Insufficient balance rejects order and redirects to /checkout', $failBal['redirect']);

// 5. Cash at Counter
echo "\n--- 5. Cash at Counter ---\n";
$co3 = req($baseUrl . '/checkout', $cGuest);
$co3Csrf = getCsrf($co3['body']);
$submitCash = req($baseUrl . '/checkout/submit', $cGuest, 'POST', [
    'csrf_token'     => $co3Csrf ?? '',
    'order_type'     => 'dine_in',
    'table_number'   => '7',
    'payment_method' => 'cash',
]);
assertOk($submitCash['status'] === 302 && preg_match('#/order/([0-9]+|CS-[A-Z0-9-]+)\?token=([a-f0-9]+)#', $submitCash['redirect'], $om2), 'Cash order redirects to receipt', $submitCash['redirect']);
$orderNumCash = $om2[1] ?? '';

// 5b. Sign Language Order API (/sign + POST /api/sign/order) + Sequential check
$signPage = req($baseUrl . '/sign', $cGuest);
assertOk($signPage['status'] === 200 && str_contains($signPage['body'], 'recognition.js'), 'GET /sign renders AI recognition view');
preg_match('/csrfToken:\s*"([^"]+)"/', $signPage['body'], $sm);
$signCsrf = $sm[1] ?? '';
$signOrderRes = req($baseUrl . '/api/sign/order', $cGuest, 'POST', [
    'csrf_token'               => $signCsrf,
    'items[0][item_id]'        => '2',
    'items[0][quantity]'       => '1',
    'items[0][option_ids][0]'  => '1',
    'items[0][option_ids][1]'  => '4',
    'items[0][notes]'          => 'Small hot coffee',
    'sign_sentence'            => 'Small hot coffee',
    'order_type'               => 'dine_in',
    'payment_method'           => 'cash',
]);
$signOrderJson = json_decode($signOrderRes['body'], true);
$orderNumSign = (string)($signOrderJson['data']['order_number'] ?? '');
$orderTokSign = (string)($signOrderJson['data']['guest_token'] ?? '');
assertOk($signOrderRes['status'] === 200 && ($signOrderJson['ok'] ?? false) === true && preg_match('/^[0-9]+$/', $orderNumSign) === 1, 'POST /api/sign/order creates sequential sign order', $signOrderRes['body']);
assertOk((int)$orderNumCash === (int)$orderNum1 + 1 && (int)$orderNumSign === (int)$orderNumCash + 1, "Three consecutive orders increment by 1 ({$orderNum1} -> {$orderNumCash} -> {$orderNumSign})");

// Track via /orders/track and verify old CS-DEMO-0001 still works
$trackNew = req($baseUrl . '/orders/track?order_number=' . urlencode('#' . $orderNumSign) . '&token=' . urlencode($orderTokSign), $cGuest);
assertOk($trackNew['status'] === 302 && str_contains($trackNew['redirect'], '/order/' . $orderNumSign), 'GET /orders/track accepts #number and redirects to receipt');
$oldOrder = req($baseUrl . '/order/CS-DEMO-0001?token=tok_demo_0001_a1b2c3d4', $cGuest);
assertOk($oldOrder['status'] === 200 && str_contains($oldOrder['body'], '#CS-DEMO-0001'), 'Old CS-DEMO-0001 order still loads and displays #CS-DEMO-0001');

// 6. Staff Polling (lightweight ?v=), Cash Collection, & Server-Enforced Transitions
echo "\n--- 6. Cashier & Kitchen Flows + Transitions + Polling ---\n";
$cCashier = sys_get_temp_dir() . '/e2e_cashier_' . uniqid() . '.txt';
$cKitchen = sys_get_temp_dir() . '/e2e_kitchen_' . uniqid() . '.txt';
assertOk(loginAs($baseUrl, $cCashier, 'cashier@cafesign.local', 'cashier123'), 'Cashier login');
assertOk(loginAs($baseUrl, $cKitchen, 'kitchen@cafesign.local', 'kitchen123'), 'Kitchen login');

$poll1Raw = req($baseUrl . '/api/staff/orders/poll?filter=all', $cCashier);
$poll1 = json_decode($poll1Raw['body'], true);
$ver1 = $poll1['data']['version'] ?? '';
assertOk(($poll1['ok'] ?? false) === true && ($poll1['data']['changed'] ?? false) === true && $ver1 !== '', 'Initial staff poll returns changed:true and version');

$poll2Raw = req($baseUrl . '/api/staff/orders/poll?filter=all&v=' . urlencode($ver1), $cCashier);
$poll2 = json_decode($poll2Raw['body'], true);
assertOk(($poll2['ok'] ?? false) === true && ($poll2['data']['changed'] ?? true) === false && strlen($poll2Raw['body']) < 250, 'Unchanged poll with ?v= returns changed:false and small payload (' . strlen($poll2Raw['body']) . ' bytes)');

$cashPage = req($baseUrl . '/staff/cashier', $cCashier);
assertOk(str_contains($cashPage['body'], '#' . $orderNumSign), 'Cashier queue displays #' . $orderNumSign);
$cashCsrf = getCsrf($cashPage['body']);

// Collect cash on cash order
$collectRes = req($baseUrl . '/staff/order/collect-cash', $cCashier, 'POST', [
    'csrf_token'   => $cashCsrf ?? '',
    'order_number' => $orderNumCash,
], false, ['X-Requested-With: XMLHttpRequest']);
$collectJson = json_decode($collectRes['body'], true);
assertOk($collectRes['status'] === 200 && ($collectJson['ok'] ?? false) === true, 'Cashier collects cash via AJAX with ok:true');

// Role check: Cashier cannot set status=preparing (HTTP 403)
$cashPrepDenied = req($baseUrl . '/staff/order/status', $cCashier, 'POST', [
    'csrf_token'   => $cashCsrf ?? '',
    'order_number' => $orderNum1,
    'status'       => 'preparing',
], false, ['X-Requested-With: XMLHttpRequest']);
assertOk($cashPrepDenied['status'] === 403, 'Server blocks Cashier from setting status=preparing (HTTP 403)');

// Invalid transition: received -> completed
$badTrans = req($baseUrl . '/staff/order/status', $cCashier, 'POST', [
    'csrf_token'   => $cashCsrf ?? '',
    'order_number' => $orderNum1,
    'status'       => 'completed',
], false, ['X-Requested-With: XMLHttpRequest']);
assertOk($badTrans['status'] === 400, 'Server rejects invalid transition received -> completed (HTTP ' . $badTrans['status'] . ')');

// Kitchen: received -> preparing
$kitPage = req($baseUrl . '/staff/kitchen', $cKitchen);
assertOk(str_contains($kitPage['body'], '#' . $orderNumSign), 'Kitchen display shows #' . $orderNumSign);
$kitCsrf = getCsrf($kitPage['body']);
$prepRes = req($baseUrl . '/staff/order/status', $cKitchen, 'POST', [
    'csrf_token'   => $kitCsrf ?? '',
    'order_number' => $orderNum1,
    'status'       => 'preparing',
], false, ['X-Requested-With: XMLHttpRequest']);
assertOk($prepRes['status'] === 200 && (json_decode($prepRes['body'], true)['ok'] ?? false) === true, 'Kitchen transitions received -> preparing');

// Cashier cannot cancel after preparation
$cancelAfterPrep = req($baseUrl . '/staff/order/status', $cCashier, 'POST', [
    'csrf_token'   => $cashCsrf ?? '',
    'order_number' => $orderNum1,
    'status'       => 'cancelled',
], false, ['X-Requested-With: XMLHttpRequest']);
assertOk($cancelAfterPrep['status'] === 400, 'Server rejects cancel after preparation (HTTP ' . $cancelAfterPrep['status'] . ')');

// Kitchen: preparing -> ready
$readyRes = req($baseUrl . '/staff/order/status', $cKitchen, 'POST', [
    'csrf_token'   => $kitCsrf ?? '',
    'order_number' => $orderNum1,
    'status'       => 'ready',
], false, ['X-Requested-With: XMLHttpRequest']);
assertOk($readyRes['status'] === 200, 'Kitchen transitions preparing -> ready');

// Role check: Kitchen cannot set status=completed (HTTP 403)
$kitCompDenied = req($baseUrl . '/staff/order/status', $cKitchen, 'POST', [
    'csrf_token'   => $kitCsrf ?? '',
    'order_number' => $orderNum1,
    'status'       => 'completed',
], false, ['X-Requested-With: XMLHttpRequest']);
assertOk($kitCompDenied['status'] === 403, 'Server blocks Kitchen from setting status=completed (HTTP 403)');

// Guest sees ready alert via status API
$statusReady = json_decode(req($baseUrl . '/api/order/status/' . $orderNum1 . '?token=' . $orderTok1, $cGuest)['body'], true);
assertOk(($statusReady['data']['is_ready'] ?? false) === true, 'Guest status API reports is_ready:true');

// Complete order
$compRes = req($baseUrl . '/staff/order/status', $cCashier, 'POST', [
    'csrf_token'   => $cashCsrf ?? '',
    'order_number' => $orderNum1,
    'status'       => 'completed',
], false, ['X-Requested-With: XMLHttpRequest']);
assertOk($compRes['status'] === 200, 'Staff transitions ready -> completed');

// 7. Customer Re-order
echo "\n--- 7. Customer Re-order ---\n";
$cCust = sys_get_temp_dir() . '/e2e_cust_' . uniqid() . '.txt';
assertOk(loginAs($baseUrl, $cCust, 'customer@cafesign.local', 'customer123'), 'Customer login');
$custMenu = req($baseUrl . '/menu', $cCust);
req($baseUrl . '/cart/add', $cCust, 'POST', ['csrf_token' => getCsrf($custMenu['body']) ?? '', 'item_id' => (string)$itemId, 'quantity' => '1']);
$custCo = req($baseUrl . '/checkout', $cCust);
$custOrd = req($baseUrl . '/checkout/submit', $cCust, 'POST', ['csrf_token' => getCsrf($custCo['body']) ?? '', 'order_type' => 'pickup', 'payment_method' => 'cash']);
preg_match('#/order/([0-9]+|CS-[A-Z0-9-]+)#', $custOrd['redirect'], $cm);
$custOrderNum = $cm[1] ?? '';
$custOrdersPage = req($baseUrl . '/customer/orders', $cCust);
$reorderRes = req($baseUrl . '/customer/reorder/' . $custOrderNum, $cCust, 'POST', [
    'csrf_token' => getCsrf($custOrdersPage['body']) ?? '',
]);
assertOk($reorderRes['status'] === 302 && str_contains($reorderRes['redirect'], '/checkout'), 'Customer re-order redirects to /checkout', $reorderRes['redirect']);
$recheckCo = req($baseUrl . '/checkout', $cCust);
assertOk($recheckCo['status'] === 200, 'Cart is populated after re-order');

// 8. Admin Category CRUD, Image Upload Security, & CSV BOM
echo "\n--- 8. Admin Category CRUD, Upload Security & CSV Export ---\n";
$cAdmin = sys_get_temp_dir() . '/e2e_admin_' . uniqid() . '.txt';
assertOk(loginAs($baseUrl, $cAdmin, 'admin@cafesign.local', 'admin123'), 'Admin login');
$admMenu = req($baseUrl . '/admin/menu', $cAdmin);
$admCsrf = getCsrf($admMenu['body']);

// Create category
$catAdd = req($baseUrl . '/admin/categories/save', $cAdmin, 'POST', [
    'csrf_token' => $admCsrf ?? '',
    'id'         => '0',
    'name_ar'    => 'تصنيف اختباري',
    'name_en'    => 'Test Category',
    'sort_order' => '99',
    'is_active'  => '1',
], true);
assertOk($catAdd['status'] === 200 && str_contains($catAdd['body'], 'Test Category'), 'Admin creates category');

// Reject fake PHP upload
$fakePhp = sys_get_temp_dir() . '/evil_' . uniqid() . '.php';
file_put_contents($fakePhp, '<?php echo "pwned"; ?>');
$badUpload = req($baseUrl . '/admin/menu/save', $cAdmin, 'POST', [
    'csrf_token'  => getCsrf($catAdd['body']) ?? ($admCsrf ?? ''),
    'id'          => '0',
    'category_id' => '1',
    'name_ar'     => 'صنف مرفوض',
    'name_en'     => 'Rejected Upload Item',
    'price'       => '10',
    'image_file'  => new CURLFile($fakePhp, 'application/x-php', 'evil.php'),
], true);
@unlink($fakePhp);
assertOk(!str_contains($badUpload['body'], 'Rejected Upload Item'), 'Admin rejects non-image PHP file upload');

// CSV Export with UTF-8 BOM and #order_number
$csvRes = req($baseUrl . '/admin/reports/export.csv', $cAdmin);
assertOk($csvRes['status'] === 200 && str_starts_with($csvRes['body'], "\xEF\xBB\xBF") && str_contains($csvRes['body'], 'Order Number') && str_contains($csvRes['body'], '#' . $orderNumSign), 'CSV export has UTF-8 BOM, English headers, and #order_number');

// 9. Login Rate Limiting (tested last with dummy email so real accounts stay clean)
echo "\n--- 9. Login Rate Limiting ---\n";
$cRate = sys_get_temp_dir() . '/e2e_rate_' . uniqid() . '.txt';
$rlEmail = 'ratelimit_test_' . uniqid() . '@cafesign.local';
for ($i = 1; $i <= 5; $i++) {
    $lp = req($baseUrl . '/login', $cRate);
    req($baseUrl . '/login', $cRate, 'POST', [
        'csrf_token' => getCsrf($lp['body']) ?? '',
        'email'      => $rlEmail,
        'password'   => 'wrongpass',
    ]);
}
$lp6 = req($baseUrl . '/login', $cRate);
$blocked = req($baseUrl . '/login', $cRate, 'POST', [
    'csrf_token' => getCsrf($lp6['body']) ?? '',
    'email'      => $rlEmail,
    'password'   => 'wrongpass',
], true);
assertOk($blocked['status'] === 200 && (str_contains($blocked['body'], '5 دقائق') || str_contains($blocked['body'], 'Too many failed')), '6th failed login attempt shows rate-limit message');

// Cleanup cookie files
foreach ([$cGuest, $cCashier, $cKitchen, $cCust, $cAdmin, $cRate] as $cf) {
    @unlink($cf);
}

$logSizeAfter = file_exists($logFile) ? filesize($logFile) : 0;
assertOk($logSizeAfter === $logSizeBefore, 'No new PHP errors in storage/logs/error.log', 'grew by ' . ($logSizeAfter - $logSizeBefore) . ' bytes');

echo "\n===================================================\n";
echo "E2E Summary: {$passed} Passed, {$failed} Failed\n";
echo "===================================================\n";
exit($failed > 0 ? 1 : 0);
