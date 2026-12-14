<?php
/**
 * CafeSign - Order Model (ORD-01 to ORD-06, PAY-01, PAY-02, OPS-04)
 *
 * Implements server-side price recalculation, atomic transactions,
 * guest security tokens, and customer order history.
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Session;
use App\Core\Auth;
use App\Core\I18n;
use PDO;
use Exception;
use RuntimeException;

class Order
{
    /**
     * Create order ticket with atomic server-side price recalculation & payments
     */
    public static function createOrder(
        ?int $userId,
        string $orderType,
        string $source,
        float $clientTotal, // For verification only; server strictly recalculates
        ?string $notes,
        array $cartItems,
        string $paymentMethod = 'demo_balance'
    ): array {
        if (empty($cartItems)) {
            throw new RuntimeException(__('cart_empty'));
        }

        $db = Database::getConnection();
        $db->beginTransaction();

        try {
            // 1. Strict Server-Side Price Recalculation (Security: Never trust browser prices)
            $serverTotal = 0.00;
            $verifiedItems = [];

            $stmtFindItem = $db->prepare('SELECT id, name_ar, name_en, price, is_available FROM menu_items WHERE id = :id LIMIT 1');
            $stmtFindOption = $db->prepare('SELECT id, name_ar, name_en, price_change FROM item_options WHERE id = :id LIMIT 1');

            foreach ($cartItems as $cartLine) {
                $itemId = (int)($cartLine['item_id'] ?? 0);
                $stmtFindItem->execute(['id' => $itemId]);
                $itemDb = $stmtFindItem->fetch();

                if (!$itemDb || (int)$itemDb['is_available'] !== 1) {
                    throw new RuntimeException(__('item_sold_out'));
                }

                $qty = max(1, (int)($cartLine['quantity'] ?? 1));
                $unitPrice = (float)$itemDb['price'];
                $optionIds = array_map('intval', (array)($cartLine['option_ids'] ?? []));
                sort($optionIds);

                $verifiedOptions = [];
                foreach ($optionIds as $optId) {
                    if ($optId <= 0) continue;
                    $stmtFindOption->execute(['id' => $optId]);
                    $optDb = $stmtFindOption->fetch();
                    if ($optDb) {
                        $unitPrice += (float)$optDb['price_change'];
                        $verifiedOptions[] = (int)$optDb['id'];
                    }
                }

                $lineTotal = $unitPrice * $qty;
                $serverTotal += $lineTotal;

                $verifiedItems[] = [
                    'item_id'    => $itemId,
                    'quantity'   => $qty,
                    'unit_price' => $unitPrice,
                    'option_ids' => $verifiedOptions,
                    'notes'      => $cartLine['notes'] ?? null,
                ];
            }

            $serverTotal = round($serverTotal, 2);

            // 2. Process Payment Method (demo_balance vs cash)
            $balanceBefore = 0.00;
            $balanceAfter  = 0.00;
            $paymentStatus = 'paid';
            $paidAt        = date('Y-m-d H:i:s');

            if ($paymentMethod === 'demo_balance') {
                if ($userId !== null && $userId > 0) {
                    $stmtUser = $db->prepare('SELECT demo_balance FROM users WHERE id = :id FOR UPDATE');
                    $stmtUser->execute(['id' => $userId]);
                    $userRow = $stmtUser->fetch();
                    if (!$userRow) {
                        throw new RuntimeException('Customer account not found.');
                    }
                    $balanceBefore = (float)$userRow['demo_balance'];
                } else {
                    $config = require __DIR__ . '/../../config/config.php';
                    $defaultStarting = (float)($config['cafe']['demo_starting_balance'] ?? 100.00);
                    $balanceBefore = (float)Session::get('_guest_demo_balance', $defaultStarting);
                }

                if ($balanceBefore < $serverTotal) {
                    throw new RuntimeException(__('insufficient_balance'));
                }

                $balanceAfter = $balanceBefore - $serverTotal;
            } elseif ($paymentMethod === 'cash') {
                // Cash at counter: payment status is pending until cashier confirms collection
                $paymentStatus = 'pending';
                $paidAt = null;
                $balanceAfter = $balanceBefore;
            } else {
                throw new RuntimeException('Invalid payment method.');
            }

            // 3. Generate Atomic Sequential Order Number (1001, 1002, ...) and Security Guest Token
            $stmtCounter = $db->prepare('SELECT next_number FROM order_counters WHERE name = :name FOR UPDATE');
            $stmtCounter->execute(['name' => 'order_number']);
            $counterRow = $stmtCounter->fetch();

            if (!$counterRow) {
                $maxStmt = $db->query("SELECT COALESCE(MAX(CAST(order_number AS UNSIGNED)), 1000) FROM orders WHERE order_number REGEXP '^[0-9]+$'");
                $nextNum = max(1001, (int)$maxStmt->fetchColumn() + 1);
                $stmtInsCounter = $db->prepare('INSERT INTO order_counters (name, next_number) VALUES (:name, :next)');
                $stmtInsCounter->execute(['name' => 'order_number', 'next' => $nextNum + 1]);
            } else {
                $nextNum = max(1001, (int)$counterRow['next_number']);
                $stmtUpdCounter = $db->prepare('UPDATE order_counters SET next_number = :next WHERE name = :name');
                $stmtUpdCounter->execute(['next' => $nextNum + 1, 'name' => 'order_number']);
            }

            $orderNumber = (string)$nextNum;
            $guestToken  = bin2hex(random_bytes(16));

            // 4. Insert into orders table
            $stmtOrder = $db->prepare(
                'INSERT INTO orders (order_number, guest_token, user_id, order_type, source, status, total, notes, paid_at, created_at)
                 VALUES (:order_number, :guest_token, :user_id, :order_type, :source, :status, :total, :notes, :paid_at, NOW())'
            );
            $stmtOrder->execute([
                'order_number' => $orderNumber,
                'guest_token'  => $guestToken,
                'user_id'      => $userId,
                'order_type'   => in_array($orderType, ['dine_in', 'takeaway'], true) ? $orderType : 'dine_in',
                'source'       => in_array($source, ['touch', 'sign'], true) ? $source : 'touch',
                'status'       => 'received',
                'total'        => $serverTotal,
                'notes'        => $notes,
                'paid_at'      => $paidAt,
            ]);

            $orderId = (int)$db->lastInsertId();

            // 5. Insert order items and options
            $stmtItem = $db->prepare(
                'INSERT INTO order_items (order_id, item_id, quantity, unit_price, notes)
                 VALUES (:order_id, :item_id, :quantity, :unit_price, :notes)'
            );

            $stmtItemOption = $db->prepare(
                'INSERT INTO order_item_options (order_item_id, option_id)
                 VALUES (:order_item_id, :option_id)'
            );

            foreach ($verifiedItems as $item) {
                $stmtItem->execute([
                    'order_id'   => $orderId,
                    'item_id'    => $item['item_id'],
                    'quantity'   => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'notes'      => $item['notes'],
                ]);

                $orderItemId = (int)$db->lastInsertId();

                foreach ($item['option_ids'] as $optId) {
                    $stmtItemOption->execute([
                        'order_item_id' => $orderItemId,
                        'option_id'     => $optId,
                    ]);
                }
            }

            // 6. Update user or guest balance if demo_balance used
            if ($paymentMethod === 'demo_balance') {
                if ($userId !== null && $userId > 0) {
                    $stmtUpdateBal = $db->prepare('UPDATE users SET demo_balance = :balance, updated_at = NOW() WHERE id = :id');
                    $stmtUpdateBal->execute([
                        'balance' => $balanceAfter,
                        'id'      => $userId,
                    ]);

                    $sessionUser = Session::get('_auth_user');
                    if (is_array($sessionUser) && (int)($sessionUser['id'] ?? 0) === $userId) {
                        $sessionUser['demo_balance'] = $balanceAfter;
                        Session::set('_auth_user', $sessionUser);
                    }
                } else {
                    Session::set('_guest_demo_balance', $balanceAfter);
                }
            }

            // 7. Insert payment record
            $stmtPay = $db->prepare(
                'INSERT INTO payments (order_id, method, amount, status, balance_after, created_at)
                 VALUES (:order_id, :method, :amount, :status, :balance_after, NOW())'
            );
            $stmtPay->execute([
                'order_id'      => $orderId,
                'method'        => $paymentMethod,
                'amount'        => $serverTotal,
                'status'        => $paymentStatus,
                'balance_after' => $balanceAfter,
            ]);

            $db->commit();

            return [
                'id'            => $orderId,
                'order_number'  => $orderNumber,
                'guest_token'   => $guestToken,
                'total'         => $serverTotal,
                'balance_after' => $balanceAfter,
                'payment_method'=> $paymentMethod,
                'payment_status'=> $paymentStatus,
            ];
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Retrieve order by order number with full line items, options, and payments
     */
    public static function findByOrderNumber(string $orderNumber): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT * FROM orders WHERE order_number = :order_number LIMIT 1');
        $stmt->execute(['order_number' => $orderNumber]);
        $order = $stmt->fetch();

        if (!$order) {
            return null;
        }

        $locale = I18n::getLocale();

        $stmtItems = $db->prepare(
            'SELECT oi.*, m.name_ar, m.name_en, m.image, m.category_id
             FROM order_items oi
             INNER JOIN menu_items m ON oi.item_id = m.id
             WHERE oi.order_id = :order_id
             ORDER BY oi.id ASC'
        );
        $stmtItems->execute(['order_id' => $order['id']]);
        $items = $stmtItems->fetchAll();

        $stmtOptions = $db->prepare(
            'SELECT oio.order_item_id, io.id AS option_id, io.name_ar, io.name_en, io.price_change, io.type
             FROM order_item_options oio
             INNER JOIN item_options io ON oio.option_id = io.id
             WHERE oio.order_item_id = :order_item_id'
        );

        foreach ($items as &$it) {
            $it['name'] = ($locale === 'ar') ? $it['name_ar'] : $it['name_en'];
            $stmtOptions->execute(['order_item_id' => $it['id']]);
            $opts = $stmtOptions->fetchAll();
            foreach ($opts as &$op) {
                $op['name'] = ($locale === 'ar') ? $op['name_ar'] : $op['name_en'];
            }
            $it['options'] = $opts;
        }

        $order['items'] = $items;

        // Fetch payment details
        $stmtPay = $db->prepare('SELECT * FROM payments WHERE order_id = :order_id LIMIT 1');
        $stmtPay->execute(['order_id' => $order['id']]);
        $order['payment'] = $stmtPay->fetch() ?: null;

        return $order;
    }

    /**
     * Check if a guest token or logged-in user matches the order permissions
     */
    public static function canAccessOrder(array $order, ?string $token = null, ?int $userId = null): bool
    {
        // 1. Staff and admin can always view orders
        if (Auth::check() && Auth::hasRole(['cashier', 'kitchen', 'admin'])) {
            return true;
        }

        // 2. Registered customer who owns the order
        if ($userId !== null && (int)($order['user_id'] ?? 0) === $userId) {
            return true;
        }

        // 3. Guest with matching security token in URL or session
        if (!empty($token) && hash_equals((string)$order['guest_token'], (string)$token)) {
            return true;
        }

        // 4. Session memory fallback (user just created the order in the current session)
        $recentCreated = Session::get('_recent_orders', []);
        if (in_array($order['order_number'], $recentCreated, true)) {
            return true;
        }

        return false;
    }

    /**
     * Get order history for a registered customer (AUTH-04)
     */
    public static function getUserOrderHistory(int $userId): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            'SELECT o.*, p.method AS payment_method, p.status AS payment_status
             FROM orders o
             LEFT JOIN payments p ON o.id = p.order_id
             WHERE o.user_id = :user_id
             ORDER BY o.id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        $orders = $stmt->fetchAll();

        foreach ($orders as &$ord) {
            $ord['items'] = self::getOrderItems((int)$ord['id']);
            $ord['item_count'] = array_sum(array_map(fn($it) => (int)$it['quantity'], $ord['items']));
        }

        return $orders;
    }

    /**
     * Get count of line items for an order
     */
    public static function getItemCountForOrder(int $orderId): int
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT SUM(quantity) AS cnt FROM order_items WHERE order_id = :order_id');
        $stmt->execute(['order_id' => $orderId]);
        $res = $stmt->fetch();
        return (int)($res['cnt'] ?? 0);
    }

    /**
     * Get order items with their selected options
     */
    public static function getOrderItems(int $orderId): array
    {
        $db = Database::getConnection();
        $stmtItems = $db->prepare(
            'SELECT oi.*, m.name_ar, m.name_en, m.image, m.category_id
             FROM order_items oi
             INNER JOIN menu_items m ON oi.item_id = m.id
             WHERE oi.order_id = :order_id
             ORDER BY oi.id ASC'
        );
        $stmtItems->execute(['order_id' => $orderId]);
        $items = $stmtItems->fetchAll();

        $locale = \App\Core\I18n::getLocale();
        foreach ($items as &$item) {
            $item['name'] = ($locale === 'en') ? $item['name_en'] : $item['name_ar'];

            $stmtOpts = $db->prepare(
                'SELECT oio.*, io.name_ar, io.name_en, io.type, io.price_change
                 FROM order_item_options oio
                 INNER JOIN item_options io ON oio.option_id = io.id
                 WHERE oio.order_item_id = :order_item_id'
            );
            $stmtOpts->execute(['order_item_id' => $item['id']]);
            $opts = $stmtOpts->fetchAll();
            foreach ($opts as &$opt) {
                $opt['name'] = ($locale === 'en') ? $opt['name_en'] : $opt['name_ar'];
            }
            $item['options'] = $opts;
        }

        return $items;
    }

    /**
     * Get staff queue orders with full line items and options (OPS-01, OPS-03, OPS-05)
     */
    public static function getStaffOrders(?string $statusFilter = null): array
    {
        $db = Database::getConnection();

        $query = 'SELECT o.*,
                         GREATEST(0, TIMESTAMPDIFF(SECOND, o.created_at, NOW())) AS db_elapsed_seconds,
                         u.name AS customer_name,
                         p.method AS payment_method,
                         p.status AS payment_status
                  FROM orders o
                  LEFT JOIN users u ON o.user_id = u.id
                  LEFT JOIN payments p ON o.id = p.order_id ';

        $params = [];
        if ($statusFilter === 'active') {
            $query .= "WHERE o.status IN ('received', 'preparing', 'ready') AND TIMESTAMPDIFF(SECOND, o.created_at, NOW()) < 43200 ";
        } elseif ($statusFilter === 'pending_cash') {
            $query .= "WHERE p.status = 'pending' AND o.status != 'cancelled' AND TIMESTAMPDIFF(SECOND, o.created_at, NOW()) < 43200 ";
        } elseif (!empty($statusFilter) && $statusFilter !== 'all') {
            $query .= "WHERE o.status = :status ";
            if (in_array($statusFilter, ['received', 'preparing', 'ready'], true)) {
                $query .= "AND TIMESTAMPDIFF(SECOND, o.created_at, NOW()) < 43200 ";
            }
            $params['status'] = $statusFilter;
        } else {
            // Default: non-stale active orders plus orders from today
            $query .= "WHERE (o.status IN ('received', 'preparing', 'ready') AND TIMESTAMPDIFF(SECOND, o.created_at, NOW()) < 43200) OR DATE(o.created_at) = CURDATE() ";
        }

        $query .= 'ORDER BY o.id DESC LIMIT 50';

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        foreach ($orders as &$ord) {
            $ord['items'] = self::getOrderItems((int)$ord['id']);
            $elapsedSec = max(0, (int)($ord['db_elapsed_seconds'] ?? 0));
            $ord['elapsed_seconds'] = $elapsedSec;
            $ord['elapsed_minutes'] = (int)floor($elapsedSec / 60);
            $ord['created_at_iso']  = gmdate('c', time() - $elapsedSec);
        }

        return $orders;
    }

    /**
     * Update order status with validation (OPS-02)
     */
    /**
     * Lightweight queue version hash for staff polling (OPS-04)
     */
    public static function getStaffQueueVersion(string $filter = 'active'): string
    {
        $db = Database::getConnection();
        $where = '1=1';
        if ($filter === 'active') {
            $where = "o.status IN ('received', 'preparing', 'ready') AND TIMESTAMPDIFF(SECOND, o.created_at, NOW()) < 43200";
        } elseif ($filter === 'pending_cash') {
            $where = "o.paid_at IS NULL AND o.status != 'cancelled' AND TIMESTAMPDIFF(SECOND, o.created_at, NOW()) < 43200";
        } elseif ($filter === 'sign') {
            $where = "o.source = 'sign'";
        }

        $sql = "SELECT COUNT(*) AS cnt,
                       COALESCE(MAX(o.id), 0) AS max_id,
                       COALESCE(MAX(o.updated_at), '') AS max_upd,
                       COALESCE(SUM(CASE WHEN o.paid_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS paid_cnt,
                       COALESCE(GROUP_CONCAT(CONCAT(o.id, ':', o.status) ORDER BY o.id DESC SEPARATOR ','), '') AS states
                FROM orders o
                WHERE {$where}";
        $row = $db->query($sql)->fetch();
        return md5(json_encode($row ?: []));
    }

    /**
     * Update order status with server-side state machine enforcement (OPS-02)
     */
    public static function updateStatus(string $orderNumber, string $newStatus): bool
    {
        $transitions = [
            'received'  => ['preparing', 'cancelled'],
            'preparing' => ['ready'],
            'ready'     => ['completed'],
            'completed' => [],
            'cancelled' => [],
        ];

        if (!array_key_exists($newStatus, $transitions)) {
            throw new RuntimeException('Invalid order status: ' . $newStatus);
        }

        $order = self::findByOrderNumber($orderNumber);
        if (!$order) {
            throw new RuntimeException('Order not found');
        }

        $currentStatus = (string)$order['status'];
        if ($currentStatus === $newStatus) {
            return true;
        }

        if (!in_array($newStatus, $transitions[$currentStatus] ?? [], true)) {
            throw new RuntimeException("Invalid status transition from {$currentStatus} to {$newStatus}");
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('UPDATE orders SET status = :status, updated_at = NOW() WHERE order_number = :order_number');
        return $stmt->execute([
            'status'       => $newStatus,
            'order_number' => $orderNumber,
        ]);
    }

    /**
     * Mark cash order as collected and paid (OPS-01)
     */
    public static function collectCash(string $orderNumber): bool
    {
        $db = Database::getConnection();
        $order = self::findByOrderNumber($orderNumber);
        if (!$order) {
            throw new RuntimeException('Order not found');
        }

        $orderId = (int)$order['id'];

        $db->beginTransaction();
        try {
            // 1. Update order paid_at
            $stmtOrder = $db->prepare('UPDATE orders SET paid_at = NOW(), updated_at = NOW() WHERE id = :id');
            $stmtOrder->execute(['id' => $orderId]);

            // 2. Update payment record
            $stmtPay = $db->prepare('UPDATE payments SET status = "paid" WHERE order_id = :order_id');
            $stmtPay->execute(['order_id' => $orderId]);

            $db->commit();
            return true;
        } catch (\Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Get real-time metric counts for staff dashboards (OPS-01, OPS-03)
     */
    public static function getStaffMetrics(): array
    {
        $db = Database::getConnection();

        // Active count
        $stmtActive = $db->query("SELECT COUNT(*) AS cnt FROM orders WHERE status IN ('received', 'preparing', 'ready')");
        $activeCount = (int)($stmtActive->fetch()['cnt'] ?? 0);

        // Sign language orders
        $stmtSign = $db->query("SELECT COUNT(*) AS cnt FROM orders WHERE source = 'sign' AND DATE(created_at) = CURDATE()");
        $signCount = (int)($stmtSign->fetch()['cnt'] ?? 0);

        // Completed today
        $stmtDone = $db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(total), 0) AS revenue FROM orders WHERE status = 'completed' AND DATE(created_at) = CURDATE()");
        $doneRow = $stmtDone->fetch();
        $doneCount = (int)($doneRow['cnt'] ?? 0);
        $todayRevenue = (float)($doneRow['revenue'] ?? 0);

        // Pending cash payments
        $stmtPending = $db->query("SELECT COUNT(*) AS cnt FROM orders o JOIN payments p ON o.id = p.order_id WHERE p.status = 'pending' AND o.status != 'cancelled'");
        $pendingCashCount = (int)($stmtPending->fetch()['cnt'] ?? 0);

        return [
            'active_orders'       => $activeCount,
            'sign_orders'         => $signCount,
            'completed_today'     => $doneCount,
            'today_revenue'       => $todayRevenue,
            'pending_cash_orders' => $pendingCashCount,
        ];
    }
}
