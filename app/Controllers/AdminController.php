<?php
/**
 * CafeSign - Administrator Portal Controller (ADM-01, ADM-02, ADM-03, ADM-04, ADM-05)
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\Database;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;

class AdminController extends Controller
{
    /**
     * Admin overview dashboard (KPIs, revenue, quick stats)
     */
    public function index(): void
    {
        Auth::requireRole('admin', '/login');

        $db = Database::getConnection();

        // 1. Core KPIs
        $stmtRevenue = $db->query("SELECT COALESCE(SUM(total), 0) AS rev FROM orders WHERE status = 'completed'");
        $totalRevenue = (float)($stmtRevenue->fetch()['rev'] ?? 0);

        $stmtOrders = $db->query("SELECT COUNT(*) AS cnt FROM orders");
        $totalOrders = (int)($stmtOrders->fetch()['cnt'] ?? 0);

        $stmtSign = $db->query("SELECT COUNT(*) AS cnt FROM orders WHERE source = 'sign'");
        $totalSignOrders = (int)($stmtSign->fetch()['cnt'] ?? 0);

        $stmtUsers = $db->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'customer'");
        $totalCustomers = (int)($stmtUsers->fetch()['cnt'] ?? 0);

        // 2. Top 5 selling items
        $stmtTop = $db->query(
            "SELECT mi.name_ar, mi.name_en, SUM(oi.quantity) AS qty, SUM(oi.unit_price * oi.quantity) AS revenue
             FROM order_items oi
             JOIN menu_items mi ON oi.item_id = mi.id
             JOIN orders o ON oi.order_id = o.id
             WHERE o.status = 'completed'
             GROUP BY mi.id
             ORDER BY qty DESC
             LIMIT 5"
        );
        $topItems = $stmtTop->fetchAll();

        // 3. Recent 8 orders
        $recentOrders = Order::getStaffOrders('all');

        // 4. Touch vs Sign count + 7-day sales series for dashboard charts
        $stmtTouch = $db->query("SELECT COUNT(*) AS cnt FROM orders WHERE source = 'touch'");
        $totalTouchOrders = (int)($stmtTouch->fetch()['cnt'] ?? 0);

        $stmtDaily = $db->query(
            "SELECT DATE(created_at) AS day, COALESCE(SUM(total), 0) AS rev, COUNT(*) AS cnt
             FROM orders
             WHERE status != 'cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at)
             ORDER BY day ASC"
        );
        $dailySales = $stmtDaily->fetchAll();

        $stmtStale = $db->query(
            "SELECT COUNT(*) AS cnt FROM orders
             WHERE status IN ('received', 'preparing', 'ready')
               AND TIMESTAMPDIFF(SECOND, created_at, NOW()) >= 43200"
        );
        $staleOrdersCount = (int)($stmtStale->fetch()['cnt'] ?? 0);

        $this->render('admin/index', [
            'pageTitle'        => __('admin_dashboard'),
            'totalRevenue'     => $totalRevenue,
            'totalOrders'      => $totalOrders,
            'totalSignOrders'  => $totalSignOrders,
            'totalTouchOrders' => $totalTouchOrders,
            'totalCustomers'   => $totalCustomers,
            'topItems'         => $topItems,
            'recentOrders'     => array_slice($recentOrders, 0, 8),
            'dailySales'       => $dailySales,
            'staleOrdersCount' => $staleOrdersCount,
        ], 'admin');
    }

    /**
     * Archive stale active orders (> 12 hours old) so queues stay clean
     */
    public function archiveStaleOrders(): void
    {
        Auth::requireRole('admin', '/login');
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "UPDATE orders
             SET status = 'completed', updated_at = NOW()
             WHERE status IN ('received', 'preparing', 'ready')
               AND TIMESTAMPDIFF(SECOND, created_at, NOW()) >= 43200"
        );
        $stmt->execute();
        $count = $stmt->rowCount();
        Session::setFlash('success', "Archived {$count} stale order(s).");
        $this->redirect('/admin');
    }

    /**
     * Reset demo balance & archive stale demo orders (only when DEMO_MODE is true)
     */
    public function resetDemoData(): void
    {
        Auth::requireRole('admin', '/login');
        if (!is_demo_mode()) {
            $this->redirect('/admin');
            return;
        }
        $db = Database::getConnection();
        $db->exec("UPDATE users SET demo_balance = 100.00 WHERE email = 'customer@cafesign.local'");
        $db->exec("UPDATE orders SET status = 'completed', updated_at = NOW() WHERE status IN ('received', 'preparing', 'ready')");
        Session::setFlash('success', 'Demo customer balance reset to 100.00 SAR and active queue cleared.');
        $this->redirect('/admin');
    }

    /**
     * Menu & Categories Management (ADM-01)
     */
    public function menu(): void
    {
        Auth::requireRole('admin', '/login');

        $categories = Category::getAll();
        $items      = MenuItem::getAll();

        $this->render('admin/menu', [
            'pageTitle'  => 'Menu & Catalog Management',
            'categories' => $categories,
            'items'      => $items,
        ], 'admin');
    }

    /**
     * Create or edit a menu item (ADM-01)
     */
    public function saveItem(): void
    {
        $this->validateCsrf();
        Auth::requireRole('admin', '/login');

        $id          = (int)Request::input('id', 0);
        $categoryId  = (int)Request::input('category_id', 1);
        $nameAr      = trim((string)Request::input('name_ar', ''));
        $nameEn      = trim((string)Request::input('name_en', ''));
        $price       = (float)Request::input('price', 0);
        $descAr      = trim((string)Request::input('description_ar', ''));
        $descEn      = trim((string)Request::input('description_en', ''));
        $isAvailable = Request::input('is_available') !== null ? 1 : 0;
        $image       = trim((string)Request::input('image', 'public/images/espresso.jpg'));

        if (isset($_FILES['image_file']) && (int)($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $image = $this->handleImageUpload($_FILES['image_file']);
            } catch (\RuntimeException $e) {
                Session::setFlash('error', $e->getMessage());
                $this->redirect('/admin/menu');
                return;
            }
        }

        if ($nameAr === '') {
            $nameAr = $nameEn;
        }
        if ($descAr === '') {
            $descAr = $descEn;
        }

        if (empty($nameEn) || $price <= 0) {
            Session::setFlash('error', 'Please fill in all required fields with a valid price.');
            $this->redirect('/admin/menu');
            return;
        }

        $db = Database::getConnection();

        if ($id > 0) {
            $stmt = $db->prepare(
                'UPDATE menu_items SET category_id = :cat, name_ar = :nar, name_en = :nen,
                 price = :price, description_ar = :dar, description_en = :den,
                 image = :img, is_available = :avail, updated_at = NOW()
                 WHERE id = :id'
            );
            $stmt->execute([
                'id'    => $id,
                'cat'   => $categoryId,
                'nar'   => $nameAr,
                'nen'   => $nameEn,
                'price' => $price,
                'dar'   => $descAr,
                'den'   => $descEn,
                'img'   => $image,
                'avail' => $isAvailable,
            ]);
            Session::setFlash('success', 'Menu item updated successfully!');
        } else {
            $stmt = $db->prepare(
                'INSERT INTO menu_items (category_id, name_ar, name_en, price, description_ar, description_en, image, is_available, created_at)
                 VALUES (:cat, :nar, :nen, :price, :dar, :den, :img, :avail, NOW())'
            );
            $stmt->execute([
                'cat'   => $categoryId,
                'nar'   => $nameAr,
                'nen'   => $nameEn,
                'price' => $price,
                'dar'   => $descAr,
                'den'   => $descEn,
                'img'   => $image,
                'avail' => $isAvailable,
            ]);
            Session::setFlash('success', 'New menu item added successfully!');
        }

        $this->redirect('/admin/menu');
    }

    /**
     * Validate and store uploaded menu item image (ADM-01)
     */
    private function handleImageUpload(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Image upload failed. Please try again.');
        }

        $maxBytes = 2 * 1024 * 1024;
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
            throw new \RuntimeException('Image size must be under 2 MB.');
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new \RuntimeException('Invalid uploaded image file.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($tmpPath);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if (!is_string($mime) || !isset($allowed[$mime])) {
            throw new \RuntimeException('Unsupported image type. Allowed: JPG, PNG, WEBP.');
        }

        $uploadDir = __DIR__ . '/../../public/uploads/menu';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        $destPath = $uploadDir . '/' . $filename;
        if (!move_uploaded_file($tmpPath, $destPath)) {
            throw new \RuntimeException('Could not save uploaded image on server.');
        }

        return 'public/uploads/menu/' . $filename;
    }

    /**
     * Create or update a menu category (ADM-01)
     */
    public function saveCategory(): void
    {
        $this->validateCsrf();
        Auth::requireRole('admin', '/login');

        $id        = (int)Request::input('id', 0);
        $nameAr    = trim((string)Request::input('name_ar', ''));
        $nameEn    = trim((string)Request::input('name_en', ''));
        $sortOrder = (int)Request::input('sort_order', 0);
        $isActive  = Request::input('is_active') !== null ? 1 : 0;

        if ($nameAr === '') {
            $nameAr = $nameEn;
        }
        if ($nameEn === '') {
            Session::setFlash('error', 'Please enter a category name.');
            $this->redirect('/admin/menu');
            return;
        }

        Category::save($id, $nameAr, $nameEn, $sortOrder, $isActive);
        Session::setFlash('success', $id > 0 ? 'Category updated successfully!' : 'Category added successfully!');
        $this->redirect('/admin/menu');
    }

    /**
     * Delete a menu category if empty (ADM-01)
     */
    public function deleteCategory(): void
    {
        $this->validateCsrf();
        Auth::requireRole('admin', '/login');

        $id = (int)Request::input('id', 0);
        if ($id > 0 && Category::delete($id)) {
            Session::setFlash('success', 'Category deleted successfully.');
        } else {
            Session::setFlash('error', 'Cannot delete a category that contains menu items.');
        }
        $this->redirect('/admin/menu');
    }

    /**
     * Fast toggle item availability (AJAX or POST)
     */
    public function toggleItemAvailability(): void
    {
        $this->validateCsrf();
        Auth::requireRole('admin', '/login');

        $itemId = (int)Request::input('id', 0);
        $db = Database::getConnection();

        $stmt = $db->prepare('UPDATE menu_items SET is_available = IF(is_available = 1, 0, 1), updated_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $itemId]);

        if (Request::isAjax()) {
            $check = $db->prepare('SELECT is_available FROM menu_items WHERE id = :id');
            $check->execute(['id' => $itemId]);
            $newVal = (int)($check->fetch()['is_available'] ?? 0);
            $this->json(['id' => $itemId, 'is_available' => $newVal], 200);
            return;
        }

        Session::setFlash('success', 'Item availability updated.');
        $this->redirect('/admin/menu');
    }

    /**
     * Delete menu item
     */
    public function deleteItem(): void
    {
        $this->validateCsrf();
        Auth::requireRole('admin', '/login');

        $itemId = (int)Request::input('id', 0);
        $db = Database::getConnection();

        $stmt = $db->prepare('DELETE FROM menu_items WHERE id = :id');
        $stmt->execute(['id' => $itemId]);

        Session::setFlash('success', 'Item deleted from menu.');
        $this->redirect('/admin/menu');
    }

    /**
     * Staff Accounts Management (ADM-02)
     */
    public function staff(): void
    {
        Auth::requireRole('admin', '/login');

        $db = Database::getConnection();
        $stmt = $db->query('SELECT * FROM users ORDER BY role, id ASC');
        $staffMembers = $stmt->fetchAll();

        $this->render('admin/staff', [
            'pageTitle' => 'Staff & User Management',
            'users'     => $staffMembers,
        ], 'admin');
    }

    /**
     * Save / Add Staff account (ADM-02)
     */
    public function saveStaff(): void
    {
        $this->validateCsrf();
        Auth::requireRole('admin', '/login');

        $id       = (int)Request::input('id', 0);
        $name     = trim((string)Request::input('name', ''));
        $email    = strtolower(trim((string)Request::input('email', '')));
        $role     = (string)Request::input('role', 'cashier');
        $password = (string)Request::input('password', '');

        if (empty($name) || empty($email)) {
            Session::setFlash('error', 'Name and email are required.');
            $this->redirect('/admin/staff');
            return;
        }

        $db = Database::getConnection();

        if ($id > 0) {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare('UPDATE users SET name = :name, email = :email, role = :role, password_hash = :hash WHERE id = :id');
                $stmt->execute(['id' => $id, 'name' => $name, 'email' => $email, 'role' => $role, 'hash' => $hash]);
            } else {
                $stmt = $db->prepare('UPDATE users SET name = :name, email = :email, role = :role WHERE id = :id');
                $stmt->execute(['id' => $id, 'name' => $name, 'email' => $email, 'role' => $role]);
            }
            Session::setFlash('success', 'User account updated successfully.');
        } else {
            if (empty($password)) {
                Session::setFlash('error', 'Password is required when creating a new user.');
                $this->redirect('/admin/staff');
                return;
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO users (name, email, password_hash, role, created_at) VALUES (:name, :email, :hash, :role, NOW())');
            $stmt->execute(['name' => $name, 'email' => $email, 'hash' => $hash, 'role' => $role]);
            Session::setFlash('success', 'New staff account created successfully!');
        }

        $this->redirect('/admin/staff');
    }

    /**
     * Sales & Operations Reports (ADM-03)
     */
    public function reports(): void
    {
        Auth::requireRole('admin', '/login');

        $range = (string)Request::input('range', 'all');
        $db = Database::getConnection();

        $query = "SELECT o.*, u.name AS customer_name, p.method AS payment_method
                  FROM orders o
                  LEFT JOIN users u ON o.user_id = u.id
                  LEFT JOIN payments p ON o.id = p.order_id ";

        if ($range === 'today') {
            $query .= "WHERE DATE(o.created_at) = CURDATE() ";
        } elseif ($range === 'week') {
            $query .= "WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) ";
        } elseif ($range === 'month') {
            $query .= "WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) ";
        }

        $query .= "ORDER BY o.id DESC";

        $stmt = $db->query($query);
        $orders = $stmt->fetchAll();

        // Calculate metrics
        $totalSales = 0;
        $signOrdersCount = 0;
        $touchOrdersCount = 0;
        foreach ($orders as $ord) {
            if ($ord['status'] !== 'cancelled') {
                $totalSales += (float)$ord['total'];
            }
            if ($ord['source'] === 'sign') {
                $signOrdersCount++;
            } else {
                $touchOrdersCount++;
            }
        }

        $this->render('admin/reports', [
            'pageTitle'        => 'Sales & Operations Reports',
            'orders'           => $orders,
            'totalSales'       => $totalSales,
            'signOrdersCount'  => $signOrdersCount,
            'touchOrdersCount' => $touchOrdersCount,
            'currentRange'     => $range,
        ], 'admin');
    }

    /**
     * Export reports to CSV (ADM-03)
     */
    public function exportCsv(): void
    {
        Auth::requireRole('admin', '/login');

        $db = Database::getConnection();
        $stmt = $db->query(
            "SELECT o.order_number, o.created_at, o.order_type, o.source, o.status, o.total,
                    COALESCE(u.name, 'Guest') AS customer_name,
                    COALESCE(p.method, 'none') AS payment_method,
                    COALESCE(p.status, 'pending') AS payment_status
             FROM orders o
             LEFT JOIN users u ON o.user_id = u.id
             LEFT JOIN payments p ON o.id = p.order_id
             ORDER BY o.id DESC"
        );
        $rows = $stmt->fetchAll();

        $filename = 'cafesign_orders_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        // Output UTF-8 BOM so Microsoft Excel renders Arabic correctly
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Order Number', 'Order Date', 'Order Type', 'Order Source', 'Status', 'Total (SAR)', 'Customer', 'Payment Method', 'Payment Status']);

        foreach ($rows as $r) {
            fputcsv($out, [
                '#' . $r['order_number'],
                $r['created_at'],
                $r['order_type'],
                $r['source'],
                $r['status'],
                $r['total'],
                $r['customer_name'],
                $r['payment_method'],
                $r['payment_status'],
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * Sign Vocabulary Management (ADM-04, ADM-05)
     */
    public function vocabulary(): void
    {
        Auth::requireRole('admin', '/login');

        $db = Database::getConnection();
        $stmt = $db->query('SELECT * FROM sign_vocabulary ORDER BY word_type, id ASC');
        $words = $stmt->fetchAll();

        $this->render('admin/vocabulary', [
            'pageTitle' => 'Sign Language (ASL) Vocabulary',
            'words'     => $words,
        ], 'admin');
    }
}
