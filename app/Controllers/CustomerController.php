<?php
/**
 * CafeSign - Customer Accounts & Order History Controller (AUTH-04, ORD-06)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Request;
use App\Core\Auth;
use App\Core\Database;
use App\Models\User;
use App\Models\Order;

class CustomerController extends Controller
{
    /**
     * Show customer registration form (AUTH-04)
     */
    public function showRegister(): void
    {
        if (Auth::check()) {
            $this->redirect('/');
            return;
        }

        $this->render('auth/register', [
            'pageTitle' => __('register_title'),
        ], 'customer');
    }

    /**
     * Process customer registration
     */
    public function register(): void
    {
        $this->validateCsrf();

        $name     = trim((string)Request::input('name', ''));
        $email    = strtolower(trim((string)Request::input('email', '')));
        $password = (string)Request::input('password', '');
        $confirm  = (string)Request::input('password_confirmation', '');

        if (empty($name) || empty($email) || empty($password)) {
            Session::setFlash('error', __('invalid_credentials'));
            $this->redirect('/register');
            return;
        }

        if ($password !== $confirm) {
            Session::setFlash('error', __('passwords_mismatch'));
            $this->redirect('/register');
            return;
        }

        if (strlen($password) < 6) {
            Session::setFlash('error', 'Password must be at least 6 characters.');
            $this->redirect('/register');
            return;
        }

        if (User::findByEmail($email)) {
            Session::setFlash('error', __('email_already_exists'));
            $this->redirect('/register');
            return;
        }

        // Create new customer account with default starting demo balance
        $db = Database::getConnection();
        $config = require __DIR__ . '/../../config/config.php';
        $startingBalance = (float)($config['cafe']['demo_starting_balance'] ?? 100.00);

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare(
            'INSERT INTO users (name, email, password_hash, role, demo_balance, created_at)
             VALUES (:name, :email, :password_hash, :role, :demo_balance, NOW())'
        );
        $stmt->execute([
            'name'          => $name,
            'email'         => $email,
            'password_hash' => $passwordHash,
            'role'          => 'customer',
            'demo_balance'  => $startingBalance,
        ]);

        // Auto login newly registered customer
        Auth::attempt($email, $password);

        Session::setFlash('success', 'Account created successfully! Welcome to CafeSign.');
        $this->redirect('/menu');
    }

    /**
     * View customer order history (AUTH-04)
     */
    public function orders(): void
    {
        Auth::requireRole('customer', '/login');

        $user = Auth::user();
        $orders = Order::getUserOrderHistory((int)$user['id']);

        $this->render('customer/orders', [
            'pageTitle' => __('order_history_title'),
            'user'      => $user,
            'orders'    => $orders,
        ], 'customer');
    }

    /**
     * Re-order items from a previous order (ORD-06)
     */
    public function reorder(string $orderNumber): void
    {
        $this->validateCsrf();

        Auth::requireRole('customer', '/login');
        $user = Auth::user();

        $order = Order::findByOrderNumber($orderNumber);
        if (!$order || (int)($order['user_id'] ?? 0) !== (int)$user['id']) {
            Session::setFlash('error', 'Order not found.');
            $this->redirect('/customer/orders');
            return;
        }

        // Add items from this order into current active cart
        $cart = Session::get('_cafe_cart', []);

        foreach ($order['items'] as $item) {
            $itemId = (int)$item['item_id'];
            $qty    = (int)$item['quantity'];
            $opts   = [];
            $optIds = [];

            if (!empty($item['options'])) {
                foreach ($item['options'] as $o) {
                    $optIds[] = (int)$o['option_id'];
                    $opts[]   = [
                        'id'           => (int)$o['option_id'],
                        'name'         => $o['name'],
                        'price_change' => (float)$o['price_change'],
                    ];
                }
            }
            sort($optIds);

            $uniqueKey = md5($itemId . '_' . implode('_', $optIds) . '_' . ($item['notes'] ?? ''));

            if (isset($cart[$uniqueKey])) {
                $cart[$uniqueKey]['quantity'] += $qty;
                $cart[$uniqueKey]['line_total'] = $cart[$uniqueKey]['quantity'] * $cart[$uniqueKey]['unit_price'];
            } else {
                $cart[$uniqueKey] = [
                    'unique_key'  => $uniqueKey,
                    'item_id'     => $itemId,
                    'name'        => $item['name'],
                    'image'       => $item['image'],
                    'base_price'  => (float)$item['unit_price'],
                    'option_ids'  => $optIds,
                    'options'     => $opts,
                    'unit_price'  => (float)$item['unit_price'],
                    'quantity'    => $qty,
                    'line_total'  => (float)$item['unit_price'] * $qty,
                    'notes'       => $item['notes'] ?? '',
                ];
            }
        }

        Session::set('_cafe_cart', $cart);
        Session::setFlash('success', __('reorder_success'));
        $this->redirect('/checkout');
    }
}
