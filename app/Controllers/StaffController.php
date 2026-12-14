<?php
/**
 * CafeSign - Staff Displays & Queue Management Controller (OPS-01, OPS-02, OPS-03, OPS-04, OPS-05)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Models\Order;

class StaffController extends Controller
{
    /**
     * Cashier counter terminal (OPS-01, OPS-02, OPS-05)
     */
    public function cashier(): void
    {
        Auth::requireRole(['cashier', 'admin'], '/login');

        $user   = Auth::user();
        $filter = (string)Request::input('filter', 'all');
        $orders = Order::getStaffOrders($filter);
        $stats  = Order::getStaffMetrics();

        $this->render('staff/cashier', [
            'pageTitle'     => __('cashier_dashboard'),
            'user'          => $user,
            'orders'        => $orders,
            'stats'         => $stats,
            'currentFilter' => $filter,
        ], 'staff');
    }

    /**
     * Kitchen / Barista queue display (OPS-03, OPS-05)
     */
    public function kitchen(): void
    {
        Auth::requireRole(['kitchen', 'admin'], '/login');

        $user   = Auth::user();
        $orders = Order::getStaffOrders('active');
        $stats  = Order::getStaffMetrics();

        $this->render('staff/kitchen', [
            'pageTitle' => __('kitchen_dashboard'),
            'user'      => $user,
            'orders'    => $orders,
            'stats'     => $stats,
        ], 'staff');
    }

    /**
     * Light Polling Endpoint for Staff Displays (OPS-04)
     * Returns JSON with active order count, queue version timestamp, and updated order list
     */
    public function pollApi(): void
    {
        if (!Auth::check() || !Auth::hasRole(['cashier', 'kitchen', 'admin'])) {
            $this->json(null, 403, 'Unauthorized');
            return;
        }

        $filter        = (string)Request::input('filter', 'active');
        $clientVersion = trim((string)Request::input('v', ''));
        $version       = Order::getStaffQueueVersion($filter);

        if ($clientVersion !== '' && hash_equals($version, $clientVersion)) {
            $this->json([
                'changed'   => false,
                'version'   => $version,
                'timestamp' => time(),
            ]);
            return;
        }

        $orders = Order::getStaffOrders($filter);
        $stats  = Order::getStaffMetrics();

        $this->json([
            'changed'   => true,
            'version'   => $version,
            'timestamp' => time(),
            'stats'     => $stats,
            'orders'    => $orders,
        ]);
    }

    /**
     * Advance / Change order status (OPS-02)
     */
    public function updateStatus(): void
    {
        $this->validateCsrf();
        Auth::requireRole(['cashier', 'kitchen', 'admin'], '/login');

        $orderNumber = (string)Request::input('order_number', '');
        $status      = (string)Request::input('status', '');
        $role        = (string)Auth::role();

        // Role-based transition permissions:
        // Kitchen: preparing, ready | Cashier: completed, cancelled | Admin: all
        $roleAllowedStatuses = [
            'kitchen' => ['preparing', 'ready'],
            'cashier' => ['completed', 'cancelled'],
            'admin'   => ['preparing', 'ready', 'completed', 'cancelled'],
        ];
        if (!in_array($status, $roleAllowedStatuses[$role] ?? [], true)) {
            $msg = 'Your role (' . $role . ') is not permitted to set order status to "' . $status . '".';
            if (Request::isAjax()) {
                $this->json(null, 403, $msg);
                return;
            }
            Session::setFlash('error', $msg);
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
            return;
        }

        try {
            Order::updateStatus($orderNumber, $status);

            if (Request::isAjax()) {
                $this->json([
                    'order_number' => $orderNumber,
                    'status'       => $status,
                    'status_label' => __('status_' . $status),
                ], 200);
                return;
            }

            Session::setFlash('success', 'Order #' . $orderNumber . ' status updated to: ' . __('status_' . $status));
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/staff/cashier');
        } catch (\Exception $e) {
            if (Request::isAjax()) {
                $this->json(null, 400, $e->getMessage());
                return;
            }
            Session::setFlash('error', $e->getMessage());
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/staff/cashier');
        }
    }

    /**
     * Settle cash payment at counter (OPS-01)
     */
    public function collectCash(): void
    {
        $this->validateCsrf();
        Auth::requireRole(['cashier', 'admin'], '/login');

        $orderNumber = (string)Request::input('order_number', '');

        try {
            Order::collectCash($orderNumber);

            if (Request::isAjax()) {
                $this->json(['order_number' => $orderNumber, 'paid' => true], 200);
                return;
            }

            Session::setFlash('success', 'Cash payment collected for order #' . $orderNumber . '!');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/staff/cashier');
        } catch (\Exception $e) {
            if (Request::isAjax()) {
                $this->json(null, 400, $e->getMessage());
                return;
            }
            Session::setFlash('error', $e->getMessage());
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/staff/cashier');
        }
    }
}
