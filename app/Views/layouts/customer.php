<?php
/**
 * buna bet (CafeSign) - Customer Layout (Mobile-first, WCAG AA, SVG Icons)
 */
use App\Core\I18n;
use App\Core\Auth;
use App\Core\Session;
use App\Core\Request;

$locale = I18n::getLocale();
$dir = I18n::dir();
$currentUri = Request::uri();
$user = Auth::check() ? Auth::user() : Auth::guest();
$cartData = \App\Controllers\CartController::getCartData();
$isCheckoutPage = str_starts_with($currentUri, '/checkout');
$demoClass = is_demo_mode() ? 'has-demo-bar' : '';
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="theme-color" content="#b5532b">
    <meta name="description" content="buna bet — Specialty Coffee &amp; Cinnabon · Touch &amp; ASL Ordering">
    <title>buna bet<?= isset($pageTitle) && $pageTitle !== '' ? ' | ' . e($pageTitle) : '' ?></title>
    <link rel="icon" type="image/png" href="<?= e(url('public/images/bunabet-favicon.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('public/images/bunabet-favicon.png')) ?>">

    <!-- Fonts: Fraunces (Display), Plus Jakarta Sans (UI), Tajawal (Arabic) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">

    <!-- Design System Stylesheet -->
    <link rel="stylesheet" href="<?= e(url('public/css/app.css?v=4.0')) ?>">
</head>
<body class="<?= $demoClass ?>">
    <div class="app-container">
        <!-- Top Application Header -->
        <header class="site-header" role="banner">
            <div class="header-inner container-wide">
                <a href="<?= e(url('/')) ?>" class="brand" aria-label="buna bet">
                    <img src="<?= e(url('public/images/bunabet-logo-terracotta.png')) ?>" alt="buna bet" class="buna-brand-logo">
                </a>

                <nav class="desktop-nav" aria-label="Main Navigation">
                    <a href="<?= e(url('/')) ?>" class="nav-link <?= $currentUri === '/' ? 'active' : '' ?>">
                        <?= icon('home', 16) ?> <span>Home</span>
                    </a>
                    <a href="<?= e(url('/menu')) ?>" class="nav-link <?= str_starts_with($currentUri, '/menu') ? 'active' : '' ?>">
                        <?= icon('coffee', 16) ?> <span>Menu</span>
                    </a>
                    <a href="<?= e(url('/sign')) ?>" class="nav-link <?= str_starts_with($currentUri, '/sign') ? 'active' : '' ?>">
                        <?= icon('hand', 16) ?> <span>Sign Order</span>
                    </a>
                    <a href="<?= e(url('/orders/track')) ?>" class="nav-link <?= str_starts_with($currentUri, '/orders/track') ? 'active' : '' ?>">
                        <?= icon('search', 16) ?> <span>Track Order</span>
                    </a>
                </nav>

                <div class="header-actions" style="display: flex; align-items: center; gap: 10px;">
                    <!-- Cart Icon with Top-Right Badge (No Text Collision) -->
                    <a href="<?= e(url('/checkout')) ?>" class="nav-cart-btn" aria-label="Shopping Cart">
                        <?= icon('shopping-cart', 20) ?>
                        <span class="cart-badge" style="<?= $cartData['count'] > 0 ? '' : 'display:none;' ?>">
                            <?= (int)$cartData['count'] ?>
                        </span>
                    </a>

                    <!-- Account Chip + Dropdown (History & Logout live here) -->
                    <div class="account-chip-wrap">
                        <button type="button" id="accountChipBtn" class="account-chip-btn" aria-expanded="false" aria-haspopup="true">
                            <?= icon('user', 16) ?>
                            <span style="max-width: 110px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                <?= Auth::check() ? e($user['name']) : 'Guest' ?>
                            </span>
                            <span class="account-balance-pill"><?= e(format_price($user['demo_balance'] ?? 100.00)) ?></span>
                            <?= icon('chevron-down', 14) ?>
                        </button>

                        <div id="accountDropdown" class="account-dropdown" role="menu">
                            <?php if (Auth::check()): ?>
                                <?php if (Auth::hasRole('admin')): ?>
                                    <a href="<?= e(url('/admin')) ?>"><?= icon('layout-dashboard', 16) ?> <span>Admin Portal</span></a>
                                <?php elseif (Auth::hasRole('cashier')): ?>
                                    <a href="<?= e(url('/staff/cashier')) ?>"><?= icon('monitor', 16) ?> <span>Cashier Terminal</span></a>
                                <?php elseif (Auth::hasRole('kitchen')): ?>
                                    <a href="<?= e(url('/staff/kitchen')) ?>"><?= icon('flame', 16) ?> <span>Kitchen Display</span></a>
                                <?php elseif (Auth::hasRole('customer')): ?>
                                    <a href="<?= e(url('/customer/orders')) ?>"><?= icon('receipt', 16) ?> <span>My Order History</span></a>
                                <?php endif; ?>
                                <a href="<?= e(url('/orders/track')) ?>"><?= icon('search', 16) ?> <span>Track Order</span></a>
                                <a href="<?= e(url('/logout')) ?>" style="color: var(--color-danger);"><?= icon('log-out', 16) ?> <span>Sign Out</span></a>
                            <?php else: ?>
                                <a href="<?= e(url('/register')) ?>"><?= icon('sparkles', 16) ?> <span>Create Account</span></a>
                                <a href="<?= e(url('/login')) ?>"><?= icon('shield', 16) ?> <span>Staff / Customer Login</span></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="main-content container-wide" role="main">
            <?php if (Session::hasFlash('success')): ?>
                <div class="alert alert-success" role="alert">
                    <?= icon('check-circle', 18) ?>
                    <span><?= e(Session::getFlash('success')) ?></span>
                </div>
            <?php endif; ?>

            <?php if (Session::hasFlash('error')): ?>
                <div class="alert alert-error" role="alert">
                    <?= icon('alert-triangle', 18) ?>
                    <span><?= e(Session::getFlash('error')) ?></span>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </main>

        <!-- Mobile Sticky Cart CTA Bar -->
        <?php if (!$isCheckoutPage): ?>
            <div id="mobileStickyCart" class="mobile-sticky-cart <?= $cartData['count'] > 0 ? 'visible' : '' ?>">
                <div>
                    <div style="font-size: 0.76rem; color: var(--color-cream); font-weight: 600;" data-sticky-count>
                        <?= e(pluralize((int)$cartData['count'], 'item')) ?>
                    </div>
                    <div style="font-size: 1rem; font-weight: 800;" class="tabular-nums" data-sticky-total>
                        <?= e(format_price($cartData['total'])) ?>
                    </div>
                </div>
                <a href="<?= e(url('/checkout')) ?>" class="btn btn-primary btn-sm" style="border-radius: 999px;">
                    <span>View Cart</span> <?= icon('arrow-right', 15) ?>
                </a>
            </div>
        <?php endif; ?>

        <!-- Mobile Bottom Navigation -->
        <nav class="bottom-nav" aria-label="Mobile Navigation">
            <a href="<?= e(url('/')) ?>" class="bottom-nav-item <?= $currentUri === '/' ? 'active' : '' ?>">
                <?= icon('home', 20) ?>
                <span>Home</span>
            </a>
            <a href="<?= e(url('/menu')) ?>" class="bottom-nav-item <?= str_starts_with($currentUri, '/menu') ? 'active' : '' ?>">
                <?= icon('coffee', 20) ?>
                <span>Menu</span>
            </a>
            <a href="<?= e(url('/sign')) ?>" class="bottom-nav-item <?= str_starts_with($currentUri, '/sign') ? 'active' : '' ?>">
                <?= icon('hand', 20) ?>
                <span>Sign Order</span>
            </a>
            <a href="<?= e(url('/checkout')) ?>" class="bottom-nav-item <?= $isCheckoutPage ? 'active' : '' ?>" style="position: relative;">
                <?= icon('shopping-cart', 20) ?>
                <span>Cart</span>
                <span class="cart-badge" style="<?= $cartData['count'] > 0 ? '' : 'display:none;' ?>">
                    <?= (int)$cartData['count'] ?>
                </span>
            </a>
            <a href="<?= e(url('/orders/track')) ?>" class="bottom-nav-item <?= str_starts_with($currentUri, '/orders/track') ? 'active' : '' ?>">
                <?= icon('search', 20) ?>
                <span>Track</span>
            </a>
        </nav>

        <!-- Footer -->
        <footer class="site-footer" role="contentinfo">
            <p style="font-weight: 600; color: var(--color-secondary);">buna bet &middot; powered by CafeSign &middot; KFU CCSIT</p>
        </footer>
    </div>

    <?php include __DIR__ . '/../partials/demo_bar.php'; ?>
    <script src="<?= e(url('public/js/app.js?v=4.0')) ?>"></script>
</body>
</html>
