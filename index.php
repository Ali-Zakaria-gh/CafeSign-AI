<?php
/**
 * CafeSign - Front Controller & Application Bootstrapper
 *
 * Compatible with XAMPP and InfinityFree shared hosting environments.
 */

declare(strict_types=1);

// Static file bypass for PHP built-in server (only serve non-PHP public/ assets)
if (php_sapi_name() === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
    $staticFile  = __DIR__ . $requestPath;
    if (
        str_starts_with($requestPath, '/public/')
        && !preg_match('/\.(php|phtml|phar)$/i', $requestPath)
        && is_file($staticFile)
    ) {
        return false;
    }
}

// 1. Autoloader for App\ namespace
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/app/';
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

// 2. Load global helper functions
require_once __DIR__ . '/app/Core/helpers.php';

// 3. Register central error and exception handling
\App\Core\ErrorHandler::register();

// 4. Start hardened session
\App\Core\Session::start();

// 5. Initialize localization & RTL detection
\App\Core\I18n::init();

// 6. Router definition
$router = new \App\Core\Router();

// Customer public routes
$router->get('/', [\App\Controllers\HomeController::class, 'index']);
$router->get('/lang/{lang}', [\App\Controllers\HomeController::class, 'switchLang']);
$router->get('/sign', [\App\Controllers\HomeController::class, 'signHook']);
$router->get('/menu', [\App\Controllers\MenuController::class, 'index']);
$router->get('/api/menu', [\App\Controllers\MenuController::class, 'api']);

// Cart & Ordering routes (ORD-01, ORD-02, ORD-03, PAY-01, PAY-02, ACC-03)
$router->get('/cart', [\App\Controllers\CartController::class, 'get']);
$router->post('/cart/add', [\App\Controllers\CartController::class, 'add']);
$router->post('/cart/update', [\App\Controllers\CartController::class, 'update']);
$router->post('/cart/remove', [\App\Controllers\CartController::class, 'remove']);
$router->get('/checkout', [\App\Controllers\OrderController::class, 'checkout']);
$router->post('/checkout/submit', [\App\Controllers\OrderController::class, 'submit']);
$router->post('/api/sign/order', [\App\Controllers\OrderController::class, 'submitSignOrder']);
$router->get('/order/{order_number}', [\App\Controllers\OrderController::class, 'receipt']);
$router->get('/api/order/status/{order_number}', [\App\Controllers\OrderController::class, 'statusApi']);
$router->get('/orders/track', [\App\Controllers\OrderController::class, 'trackSearch']);

// Customer Accounts & History (AUTH-04, ORD-06)
$router->get('/register', [\App\Controllers\CustomerController::class, 'showRegister']);
$router->post('/register', [\App\Controllers\CustomerController::class, 'register']);
$router->get('/customer/orders', [\App\Controllers\CustomerController::class, 'orders'], 'customer');
$router->post('/customer/reorder/{order_number}', [\App\Controllers\CustomerController::class, 'reorder'], 'customer');

// Authentication routes
$router->get('/login', [\App\Controllers\AuthController::class, 'showLogin']);
$router->post('/login', [\App\Controllers\AuthController::class, 'login']);
$router->get('/logout', [\App\Controllers\AuthController::class, 'logout']);
$router->post('/logout', [\App\Controllers\AuthController::class, 'logout']);
$router->post('/demo/login', [\App\Controllers\AuthController::class, 'demoLogin']);
$router->post('/demo/exit', [\App\Controllers\AuthController::class, 'demoExit']);

// Staff displays (Cashier & Kitchen OPS-01, OPS-03, OPS-04)
$router->get('/staff/cashier', [\App\Controllers\StaffController::class, 'cashier'], ['cashier', 'admin']);
$router->get('/staff/kitchen', [\App\Controllers\StaffController::class, 'kitchen'], ['kitchen', 'admin']);
$router->get('/api/staff/orders/poll', [\App\Controllers\StaffController::class, 'pollApi']);
$router->post('/staff/order/status', [\App\Controllers\StaffController::class, 'updateStatus']);
$router->post('/staff/order/collect-cash', [\App\Controllers\StaffController::class, 'collectCash']);

// Administrative portal (ADM-01, ADM-02, ADM-03, ADM-04)
$router->get('/admin', [\App\Controllers\AdminController::class, 'index'], 'admin');
$router->get('/admin/menu', [\App\Controllers\AdminController::class, 'menu'], 'admin');
$router->post('/admin/menu/save', [\App\Controllers\AdminController::class, 'saveItem'], 'admin');
$router->post('/admin/menu/toggle-availability', [\App\Controllers\AdminController::class, 'toggleItemAvailability'], 'admin');
$router->post('/admin/menu/delete', [\App\Controllers\AdminController::class, 'deleteItem'], 'admin');
$router->post('/admin/categories/save', [\App\Controllers\AdminController::class, 'saveCategory'], 'admin');
$router->post('/admin/categories/delete', [\App\Controllers\AdminController::class, 'deleteCategory'], 'admin');
$router->get('/admin/staff', [\App\Controllers\AdminController::class, 'staff'], 'admin');
$router->post('/admin/staff/save', [\App\Controllers\AdminController::class, 'saveStaff'], 'admin');
$router->get('/admin/reports', [\App\Controllers\AdminController::class, 'reports'], 'admin');
$router->get('/admin/reports/export.csv', [\App\Controllers\AdminController::class, 'exportCsv'], 'admin');
$router->get('/admin/vocabulary', [\App\Controllers\AdminController::class, 'vocabulary'], 'admin');
$router->post('/admin/orders/archive-stale', [\App\Controllers\AdminController::class, 'archiveStaleOrders'], 'admin');
$router->post('/admin/demo/reset', [\App\Controllers\AdminController::class, 'resetDemoData'], 'admin');

// 7. Dispatch the incoming request
$router->dispatch();
