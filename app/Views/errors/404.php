<?php
/**
 * CafeSign - 404 Not Found View
 */
use App\Core\I18n;

$locale = I18n::getLocale();
$dir = I18n::dir();
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" dir="<?= e($dir) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - <?= e(__('page_not_found')) ?> | <?= e(__('app_name')) ?></title>
    <link rel="stylesheet" href="<?= e(url('public/css/app.css')) ?>">
</head>
<body style="display: flex; align-items: center; justify-content: center; min-height: 90vh; text-align: center; padding: var(--space-md);">
    <div class="card" style="max-width: 460px; width: 100%; padding: var(--space-xl); border-top: 4px solid var(--color-primary);">
        <span style="font-size: 3.5rem; display: block; margin-bottom: 8px;">☕</span>
        <h1 style="font-size: 1.75rem; font-weight: 800; color: var(--color-primary); margin-bottom: 8px;">
            404
        </h1>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--color-text-main); margin-bottom: 8px;">
            <?= e(__('page_not_found')) ?>
        </h2>
        <p style="color: var(--color-text-muted); font-size: 0.95rem; margin-bottom: var(--space-lg); line-height: 1.6;">
            <?= e(__('page_not_found_desc')) ?>
        </p>

        <?php if (!empty($debugRouteInfo)): ?>
            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 10px; margin-bottom: var(--space-md); font-family: monospace; font-size: 0.85rem; color: #b91c1c; text-align: start; direction: ltr;">
                <strong>Debug Info:</strong><br>
                Method: <?= e($debugRouteInfo['method'] ?? '') ?><br>
                Path: <?= e($debugRouteInfo['uri'] ?? '') ?><br>
                Raw URI: <?= e($debugRouteInfo['raw_uri'] ?? '') ?><br>
                Total Registered Routes: <?= (int)($debugRouteInfo['routes_cnt'] ?? 0) ?>
            </div>
        <?php endif; ?>
        <a href="<?= e(url('/')) ?>" class="btn btn-primary btn-block">
            <?= e(__('back_to_home')) ?>
        </a>
    </div>
</body>
</html>
