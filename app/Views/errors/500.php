<?php
/**
 * CafeSign - 500 Server Error View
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
    <title><?= e(__('error_500_title')) ?> | <?= e(__('app_name')) ?></title>
    <link rel="stylesheet" href="<?= e(url('public/css/app.css')) ?>">
</head>
<body style="display: flex; align-items: center; justify-content: center; min-height: 90vh; text-align: center; padding: var(--space-md); background-color: var(--color-background);">
    <div class="card" style="max-width: 480px; width: 100%; padding: var(--space-xl); border-top: 4px solid var(--color-danger); box-shadow: var(--shadow-md);">
        <span style="font-size: 3.5rem; display: block; margin-bottom: 8px;">⚠️</span>
        <h1 style="font-size: 1.75rem; font-weight: 800; color: var(--color-danger); margin-bottom: 8px;">
            500
        </h1>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--color-text-main); margin-bottom: 8px;">
            <?= e(__('error_500_heading')) ?>
        </h2>
        <p style="color: var(--color-text-muted); font-size: 0.95rem; margin-bottom: var(--space-lg); line-height: 1.6;">
            <?= e(__('error_500_desc')) ?>
        </p>
        <a href="<?= e(url('/')) ?>" class="btn btn-primary btn-block">
            <?= e(__('back_to_home')) ?>
        </a>
    </div>
</body>
</html>
