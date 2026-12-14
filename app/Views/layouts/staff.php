<?php
/**
 * buna bet (CafeSign) - Staff Displays Layout (Cashier & Kitchen, Dark Espresso Header)
 */
use App\Core\I18n;
use App\Core\Auth;
use App\Core\Session;

$locale = I18n::getLocale();
$dir = I18n::dir();
$user = Auth::user();
$demoClass = is_demo_mode() ? 'has-demo-bar' : '';
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2a1608">
    <title>buna bet<?= isset($pageTitle) && $pageTitle !== '' ? ' | ' . e($pageTitle) : ' Staff' ?></title>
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
                    <a href="<?= e(url('/')) ?>" class="brand" aria-label="buna bet">
                        <img src="<?= e(url('public/images/bunabet-logo-cream.png')) ?>" alt="buna bet" class="buna-brand-logo">
                    </a>
                    <span class="staff-role-pill">
                        <?= e(strtoupper($user['role'] ?? 'STAFF')) ?>
                    </span>
                </div>

                <div class="header-actions" style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 0.88rem; font-weight: 600; color: #fbf6ef;">
                        <?= e($user['name'] ?? '') ?>
                    </span>
                    <a href="<?= e(url('/logout')) ?>" class="btn btn-sm btn-primary" style="min-height: 38px;">
                        <?= icon('log-out', 15) ?> <span>Logout</span>
                    </a>
                </div>
            </div>
        </header>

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
