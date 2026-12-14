<?php
/**
 * buna bet (CafeSign) - Administrator Portal Layout (Dark Espresso Header + WCAG AA Nav)
 */
use App\Core\I18n;
use App\Core\Auth;
use App\Core\Session;
use App\Core\Request;

$locale = I18n::getLocale();
$dir = I18n::dir();
$user = Auth::user();
$currentUri = Request::uri();
$demoClass = is_demo_mode() ? 'has-demo-bar' : '';
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2a1608">
    <title>buna bet<?= isset($pageTitle) && $pageTitle !== '' ? ' | ' . e($pageTitle) : ' Admin' ?></title>
    <link rel="icon" type="image/png" href="<?= e(url('public/images/bunabet-favicon.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(url('public/images/bunabet-favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('public/css/app.css?v=4.0')) ?>">
</head>
<body class="<?= $demoClass ?>">
    <div class="app-container" style="padding-bottom: 0;">
        <header class="site-header staff-header-dark" role="banner">
            <div class="header-inner container-wide">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <a href="<?= e(url('/admin')) ?>" class="brand" aria-label="buna bet">
                        <img src="<?= e(url('public/images/bunabet-logo-cream.png')) ?>" alt="buna bet" class="buna-brand-logo">
                    </a>
                    <span class="staff-role-pill">ADMIN</span>
                </div>

                <nav class="desktop-nav" style="gap: 6px;" aria-label="Admin Navigation">
                    <a href="<?= e(url('/admin')) ?>" class="staff-nav-link <?= $currentUri === '/admin' ? 'active' : '' ?>">
                        <?= icon('layout-dashboard', 15) ?> <span>Overview</span>
                    </a>
                    <a href="<?= e(url('/admin/menu')) ?>" class="staff-nav-link <?= str_starts_with($currentUri, '/admin/menu') ? 'active' : '' ?>">
                        <?= icon('coffee', 15) ?> <span>Menu Manager</span>
                    </a>
                    <a href="<?= e(url('/admin/staff')) ?>" class="staff-nav-link <?= str_starts_with($currentUri, '/admin/staff') ? 'active' : '' ?>">
                        <?= icon('users', 15) ?> <span>Staff</span>
                    </a>
                    <a href="<?= e(url('/admin/reports')) ?>" class="staff-nav-link <?= str_starts_with($currentUri, '/admin/reports') ? 'active' : '' ?>">
                        <?= icon('bar-chart', 15) ?> <span>Reports &amp; Sales</span>
                    </a>
                    <a href="<?= e(url('/admin/vocabulary')) ?>" class="staff-nav-link <?= str_starts_with($currentUri, '/admin/vocabulary') ? 'active' : '' ?>">
                        <?= icon('book-open', 15) ?> <span>Sign Vocabulary</span>
                    </a>
                </nav>

                <div class="header-actions" style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 0.86rem; font-weight: 600; color: #fbf6ef;">
                        <?= e($user['name'] ?? '') ?>
                    </span>
                    <a href="<?= e(url('/logout')) ?>" class="btn btn-sm btn-primary" style="min-height: 38px;">
                        <?= icon('log-out', 15) ?> <span>Logout</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Quick Screens Ghost Row -->
        <div style="background: #f1e4d3; border-bottom: 1px solid var(--color-border); padding: 8px 16px;">
            <div class="container-wide" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; font-size: 0.82rem;">
                <span style="color: var(--color-secondary); font-weight: 800; margin-inline-end: 4px;">Quick Screens:</span>
                <a href="<?= e(url('/staff/cashier')) ?>" class="btn btn-outline btn-sm" style="min-height: 32px; padding: 4px 12px; background: #fff;" target="_blank">
                    <?= icon('monitor', 14) ?> <span>Cashier Terminal</span>
                </a>
                <a href="<?= e(url('/staff/kitchen')) ?>" class="btn btn-outline btn-sm" style="min-height: 32px; padding: 4px 12px; background: #fff;" target="_blank">
                    <?= icon('flame', 14) ?> <span>Kitchen Display</span>
                </a>
                <a href="<?= e(url('/menu')) ?>" class="btn btn-outline btn-sm" style="min-height: 32px; padding: 4px 12px; background: #fff;" target="_blank">
                    <?= icon('smartphone', 14) ?> <span>Customer Menu</span>
                </a>
            </div>
        </div>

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
    </div>

    <?php include __DIR__ . '/../partials/demo_bar.php'; ?>
    <script src="<?= e(url('public/js/app.js?v=4.0')) ?>"></script>
</body>
</html>
