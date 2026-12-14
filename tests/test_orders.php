<?php
/**
 * CafeSign - Automated Test Suite for Cart, Orders & Simulated Payments
 * (ORD-01, ORD-02, ORD-03, ORD-04, ORD-05, PAY-01, PAY-02)
 *
 * Run via: php tests/test_orders.php
 */

declare(strict_types=1);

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

use App\Core\Database;
use App\Core\Session;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\User;

class OrderTestRunner
{
    private int $passed = 0;
    private int $failed = 0;

    public function assert(bool $condition, string $testName, string $message = ''): void
    {
        if ($condition) {
            $this->passed++;
            echo "  [\033[32mPASS\033[0m] {$testName}\n";
        } else {
            $this->failed++;
            $detail = $message ? " - {$message}" : '';
            echo "  [\033[31mFAIL\033[0m] {$testName}{$detail}\n";
        }
    }

    public function summary(): int
    {
        echo "\n===================================================\n";
        echo "Order Test Results: {$this->passed} Passed, {$this->failed} Failed\n";
        return $this->failed > 0 ? 1 : 0;
    }
}

$runner = new OrderTestRunner();
echo "Running CafeSign Orders & Payment Test Suite...\n\n";

// 1. Test MenuItem with Options
echo "[1] Testing MenuItem and Options Loading (MENU-01, MENU-03)...\n";
$item = MenuItem::findById(3); // Hot Spanish Latte
$runner->assert($item !== null, 'Item #3 (Hot Spanish Latte) found in DB');
$runner->assert(isset($item['options']['size']), 'Item has size options');
$runner->assert(isset($item['options']['milk']), 'Item has milk options');
$runner->assert(isset($item['options']['sugar']), 'Item has sugar options');

// 2. Test Order Creation Transaction (ORD-01 to ORD-05, PAY-01)
echo "\n[2] Testing Atomic Order Creation & Payment Transaction...\n";
// Create order with 1 item: Hot Spanish Latte (22 SAR) + Oat Milk (+4 SAR) = 26 SAR
$cartItems = [
    [
        'item_id'    => 3,
        'quantity'   => 1,
        'unit_price' => 26.00,
        'option_ids' => [7, 11], // Small (0.00), Oat Milk (+4.00)
        'notes'      => 'Extra hot please',
    ]
];
$total = 26.00;

// Reset test customer (user_id = 4) balance to 100.00 for idempotent test runs
Database::getConnection()->exec('UPDATE users SET demo_balance = 100.00 WHERE id = 4');
$customerBefore = User::findById(4);
$balanceBefore = (float)$customerBefore['demo_balance'];

$created = Order::createOrder(
    4,
    'dine_in',
    'touch',
    $total,
    'Window seat table 3',
    $cartItems,
    'demo_balance'
);

$runner->assert(!empty($created['order_number']), 'Order number generated: ' . ($created['order_number'] ?? ''));
$runner->assert(preg_match('/^[0-9]+$/', $created['order_number']) === 1 && (int)$created['order_number'] >= 1001, 'Order number is sequential numeric >= 1001');
$runner->assert((float)$created['total'] === 26.00, 'Order total matches 26.00 SAR');

// Verify balance deducted
$customerAfter = User::findById(4);
$balanceAfter = (float)$customerAfter['demo_balance'];
$runner->assert(abs($balanceAfter - ($balanceBefore - 26.00)) < 0.01, 'User demo balance deducted accurately (PAY-01)');

// 3. Test Order Retrieval for Receipt (PAY-02, OPS-04)
echo "\n[3] Testing Order Retrieval & Receipt Data (PAY-02)...\n";
$fetchedOrder = Order::findByOrderNumber($created['order_number']);
$runner->assert($fetchedOrder !== null, 'Order fetched successfully by order_number');
$runner->assert($fetchedOrder['status'] === 'received', 'Initial order status is "received" (OPS-02)');
$runner->assert($fetchedOrder['order_type'] === 'dine_in', 'Order type is "dine_in" (ORD-04)');
$runner->assert(!empty($fetchedOrder['items']), 'Order contains items');
$runner->assert(!empty($fetchedOrder['items'][0]['options']), 'Order item contains chosen options');
$runner->assert($fetchedOrder['payment']['method'] === 'demo_balance', 'Payment recorded with method demo_balance');

// 4. Test Insufficient Balance Rejection (PAY-01)
echo "\n[4] Testing Insufficient Balance Protection (PAY-01)...\n";
// Temporarily set user 4 balance to 5.00 SAR (lower than 26.00 SAR total)
Database::getConnection()->exec('UPDATE users SET demo_balance = 5.00 WHERE id = 4');
$rejected = false;
try {
    Order::createOrder(4, 'dine_in', 'touch', 0.00, null, $cartItems, 'demo_balance');
} catch (Exception $e) {
    $rejected = true;
}
$runner->assert($rejected === true, 'Order rejected when total exceeds simulated demo balance');
// Restore balance
Database::getConnection()->exec('UPDATE users SET demo_balance = 100.00 WHERE id = 4');

echo "\n[5] Testing Cash Payment Option...\n";
$cashOrder = Order::createOrder(null, 'takeaway', 'touch', 26.00, 'Cash test', $cartItems, 'cash');
$runner->assert(!empty($cashOrder['order_number']), 'Cash order created successfully');
$fetchedCash = Order::findByOrderNumber($cashOrder['order_number']);
$runner->assert($fetchedCash['paid_at'] === null, 'Cash order paid_at is null pending cashier collection');
$runner->assert(!empty($cashOrder['guest_token']), 'Cash order generated guest token');

echo "\n[6] Testing Guest Token Security Access (canAccessOrder)...\n";
$runner->assert(Order::canAccessOrder($fetchedCash, $cashOrder['guest_token'], null) === true, 'Valid guest token grants access');
$runner->assert(Order::canAccessOrder($fetchedCash, 'invalid_token_123', null) === false, 'Invalid guest token is denied');
$runner->assert(Order::canAccessOrder($fetchedCash, null, null) === false, 'Empty token for guest is denied');

echo "\n[7] Testing Customer Order History & Re-order (ORD-06)...\n";
$history = Order::getUserOrderHistory(4);
$runner->assert(is_array($history), 'User order history returns array');
$runner->assert(count($history) >= 1, 'User #4 has at least 1 order recorded');

exit($runner->summary());
