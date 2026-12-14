<?php
/**
 * CafeSign - Order Controller (ORD-01 to ORD-06, PAY-01, PAY-02, OPS-04, ACC-03)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\Request;
use App\Core\Auth;
use App\Core\I18n;
use App\Models\Order;
use Exception;

class OrderController extends Controller
{
    /**
     * Show order review & checkout page (ORD-02, ORD-04, ORD-05, PAY-01)
     */
    public function checkout(): void
    {
        $cart = CartController::getCartData();
        if ($cart['is_empty']) {
            Session::setFlash('error', __('cart_empty'));
            $this->redirect('/menu');
            return;
        }

        $user = Auth::check() ? Auth::user() : Auth::guest();
        $currentBalance = (float)($user['demo_balance'] ?? 100.00);
        $total = $cart['total'];
        $balanceAfter = $currentBalance - $total;
        $isAffordable = $balanceAfter >= 0;

        $this->render('order/checkout', [
            'pageTitle'      => __('checkout_title'),
            'cart'           => $cart,
            'user'           => $user,
            'currentBalance' => $currentBalance,
            'total'          => $total,
            'balanceAfter'   => $balanceAfter,
            'isAffordable'   => $isAffordable,
        ], 'customer');
    }

    /**
     * Process order submission and simulated payment (ORD-03, PAY-01)
     */
    public function submit(): void
    {
        $this->validateCsrf();

        $cart = CartController::getCartData();
        if ($cart['is_empty']) {
            Session::setFlash('error', __('cart_empty'));
            $this->redirect('/menu');
            return;
        }

        $orderType     = (string)Request::input('order_type', 'dine_in');
        $paymentMethod = (string)Request::input('payment_method', 'demo_balance');
        $notes         = trim((string)Request::input('notes', ''));
        $user          = Auth::check() ? Auth::user() : null;
        $userId        = $user ? (int)$user['id'] : null;

        try {
            $createdOrder = Order::createOrder(
                $userId,
                $orderType,
                'touch',
                $cart['total'],
                $notes !== '' ? $notes : null,
                $cart['items'],
                $paymentMethod
            );

            // Store recent order in session for seamless guest tracking
            $recent = Session::get('_recent_orders', []);
            $recent[] = $createdOrder['order_number'];
            Session::set('_recent_orders', array_unique($recent));

            // Clear shopping cart
            CartController::clearCart();

            Session::setFlash('success', __('order_placed_success'));
            $this->redirect('/order/' . $createdOrder['order_number'] . '?token=' . urlencode($createdOrder['guest_token']));
        } catch (Exception $e) {
            Session::setFlash('error', $e->getMessage());
            $this->redirect('/checkout');
        }
    }

    /**
     * Show digital order receipt & live ticket status (PAY-02, OPS-04, ACC-03)
     */
    public function receipt(string $orderNumber): void
    {
        $order = Order::findByOrderNumber($orderNumber);
        if (!$order) {
            http_response_code(404);
            require __DIR__ . '/../Views/errors/404.php';
            exit;
        }

        $token  = (string)Request::input('token', '');
        $userId = Auth::check() ? (int)Auth::user()['id'] : null;

        if (!Order::canAccessOrder($order, $token !== '' ? $token : null, $userId)) {
            http_response_code(403);
            require __DIR__ . '/../Views/errors/403.php';
            exit;
        }

        $this->render('order/receipt', [
            'pageTitle'  => __('receipt_title') . ' #' . $order['order_number'],
            'order'      => $order,
            'guestToken' => $order['guest_token'] ?? $token,
        ], 'customer');
    }

    /**
     * Lightweight status API for live tracking stepper polling (OPS-04, ACC-03)
     */
    public function statusApi(string $orderNumber): void
    {
        $order = Order::findByOrderNumber($orderNumber);
        if (!$order) {
            $this->json(null, 404, 'Order not found');
            return;
        }

        $token  = (string)Request::input('token', '');
        $userId = Auth::check() ? (int)Auth::user()['id'] : null;

        if (!Order::canAccessOrder($order, $token !== '' ? $token : null, $userId)) {
            $this->json(null, 403, 'Forbidden');
            return;
        }

        $this->json([
            'order_number' => $order['order_number'],
            'status'       => $order['status'],
            'status_label' => __('status_' . $order['status']),
            'is_ready'     => ($order['status'] === 'ready'),
            'is_completed' => ($order['status'] === 'completed'),
            'updated_at'   => $order['updated_at'] ?? $order['created_at'],
        ]);
    }

    /**
     * Order Tracking Search Page
     */
    public function trackSearch(): void
    {
        $orderNumber = trim((string)Request::input('order_number', ''));
        $token       = trim((string)Request::input('token', ''));

        if (!empty($orderNumber)) {
            $cleanNumber = strtoupper(str_replace('#', '', $orderNumber));
            $url = '/order/' . urlencode($cleanNumber);
            if (!empty($token)) {
                $url .= '?token=' . urlencode($token);
            }
            $this->redirect($url);
            return;
        }

        $this->render('order/track', [
            'pageTitle' => __('track_order_title'),
        ], 'customer');
    }

    /**
     * Create a Sign Language (ASL) order from the in-browser AI frontend
     */
    public function submitSignOrder(): void
    {
        $rawBody = file_get_contents('php://input');
        $payload = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $csrfToken = (string)($payload['csrf_token'] ?? '');
        if (!Csrf::validate($csrfToken)) {
            $this->json(null, 403, __('csrf_error'));
            return;
        }

        $items = $payload['items'] ?? [];
        if (!is_array($items) || empty($items)) {
            $this->json(null, 400, __('cart_empty'));
            return;
        }

        $orderType     = in_array($payload['order_type'] ?? '', ['dine_in', 'takeaway'], true)
            ? (string)$payload['order_type']
            : 'dine_in';
        $paymentMethod = in_array($payload['payment_method'] ?? '', ['demo_balance', 'cash'], true)
            ? (string)$payload['payment_method']
            : 'demo_balance';
        $signSentence  = trim((string)($payload['sign_sentence'] ?? ''));
        $recognized    = $payload['recognized_words'] ?? [];
        $corrections   = max(0, (int)($payload['corrections'] ?? 0));

        $notes = $signSentence !== ''
            ? 'Sign Language (ASL): ' . $signSentence
            : 'Sign Language (ASL) order';

        $user   = Auth::check() ? Auth::user() : null;
        $userId = $user ? (int)$user['id'] : null;

        try {
            $createdOrder = Order::createOrder(
                $userId,
                $orderType,
                'sign',
                0.00,
                $notes,
                $items,
                $paymentMethod
            );

            // Log sign session metadata (no video/camera data is ever stored)
            try {
                $db = Database::getConnection();
                $stmtSign = $db->prepare(
                    'INSERT INTO sign_sessions (order_id, recognized_words, final_sentence, corrections, model_version_id, created_at)
                     VALUES (:order_id, :words, :sentence, :corrections, 1, NOW())'
                );
                $stmtSign->execute([
                    'order_id'    => (int)$createdOrder['id'],
                    'words'       => json_encode(is_array($recognized) ? array_values($recognized) : [], JSON_UNESCAPED_UNICODE),
                    'sentence'    => $signSentence !== '' ? $signSentence : null,
                    'corrections' => $corrections,
                ]);
            } catch (Exception $ignored) {
                // Do not fail order if optional sign_sessions metadata insert fails
            }

            $recent = Session::get('_recent_orders', []);
            $recent[] = $createdOrder['order_number'];
            Session::set('_recent_orders', array_unique($recent));

            Session::setFlash('success', __('order_placed_success'));
            $redirectUrl = url('/order/' . $createdOrder['order_number'] . '?token=' . urlencode($createdOrder['guest_token']));

            $this->json([
                'order_number' => $createdOrder['order_number'],
                'guest_token'  => $createdOrder['guest_token'],
                'total'        => $createdOrder['total'],
                'redirect_url' => $redirectUrl,
            ]);
        } catch (Exception $e) {
            $this->json(null, 400, $e->getMessage());
        }
    }
}
