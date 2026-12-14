<?php
/**
 * CafeSign - Admin Sales Reports & Analytics View (ADM-03)
 */
$range = $currentRange ?? 'all';
?>
<div style="margin-bottom: var(--space-md);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--color-text-main); margin-bottom: 4px;">
                📈 Sales & Operations Reports (ADM-03)
            </h1>
            <p style="font-size: 0.9rem; color: var(--color-text-muted);">
                Track sales metrics, order sources (Touch & Sign Language), and export CSV reports
            </p>
        </div>

        <div>
            <a href="<?= e(url('/admin/reports/export.csv')) ?>" class="btn btn-primary" style="box-shadow: var(--shadow-sm);">
                📥 Export Full Report (CSV / Excel)
            </a>
        </div>
    </div>
</div>

<!-- Date Filter Pills -->
<div class="filter-pill-nav">
    <a href="<?= e(url('/admin/reports?range=all')) ?>" class="filter-pill <?= $range === 'all' ? 'active' : '' ?>">
        All Time (<?= count($orders) ?> orders)
    </a>
    <a href="<?= e(url('/admin/reports?range=today')) ?>" class="filter-pill <?= $range === 'today' ? 'active' : '' ?>">
        Today Only
    </a>
    <a href="<?= e(url('/admin/reports?range=week')) ?>" class="filter-pill <?= $range === 'week' ? 'active' : '' ?>">
        Last 7 Days
    </a>
    <a href="<?= e(url('/admin/reports?range=month')) ?>" class="filter-pill <?= $range === 'month' ? 'active' : '' ?>">
        Last 30 Days
    </a>
</div>

<!-- Metrics Breakdown Cards -->
<div class="dashboard-stats">
    <div class="stat-box" style="border-top: 4px solid var(--color-primary);">
        <div class="stat-label">💰 Period Sales Total</div>
        <div class="stat-value"><?= e(format_price($totalSales)) ?></div>
    </div>

    <div class="stat-box" style="border-top: 4px solid #3b82f6;">
        <div class="stat-label">📱 Touch Screen Orders</div>
        <div class="stat-value" style="color: #2563eb;"><?= (int)$touchOrdersCount ?></div>
    </div>

    <div class="stat-box" style="border-top: 4px solid #d97706;">
        <div class="stat-label">🤟 Sign Language Orders</div>
        <div class="stat-value" style="color: #d97706;"><?= (int)$signOrdersCount ?></div>
    </div>

    <div class="stat-box" style="border-top: 4px solid #10b981;">
        <div class="stat-label">📊 Average Order Value</div>
        <div class="stat-value" style="color: #059669;">
            <?= count($orders) > 0 ? e(format_price($totalSales / count($orders))) : '0.00 SAR' ?>
        </div>
    </div>
</div>

<!-- Detailed Orders Table Card -->
<div class="card" style="background: #ffffff; margin-bottom: var(--space-xl);">
    <div class="card-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: start; font-size: 0.92rem;">
                <thead>
                    <tr style="background: var(--color-surface-subtle); border-bottom: 2px solid var(--color-border); color: var(--color-text-main);">
                        <th style="padding: 12px 16px;">Order #</th>
                        <th style="padding: 12px 16px;">Date & Time</th>
                        <th style="padding: 12px 16px;">Customer</th>
                        <th style="padding: 12px 16px;">Type</th>
                        <th style="padding: 12px 16px;">Source</th>
                        <th style="padding: 12px 16px;">Payment</th>
                        <th style="padding: 12px 16px;">Total</th>
                        <th style="padding: 12px 16px; text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="8" style="padding: 30px; text-align: center; color: var(--color-text-muted);">
                                No orders recorded for this time period.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                            <tr style="border-bottom: 1px solid var(--color-border-subtle);">
                                <td style="padding: 12px 16px; font-weight: 800; font-size: 0.95rem; color: var(--color-text-main);">
                                    <a href="<?= e(url('/order/' . $ord['order_number'])) ?>" target="_blank" style="color: var(--color-primary); text-decoration: underline;">
                                        #<?= e($ord['order_number']) ?>
                                    </a>
                                </td>
                                <td style="padding: 12px 16px; font-size: 0.82rem; color: var(--color-text-muted);"><?= e($ord['created_at']) ?></td>
                                <td style="padding: 12px 16px;"><?= e($ord['customer_name'] ?? 'Guest') ?></td>
                                <td style="padding: 12px 16px;"><?= e(__('order_type_' . $ord['order_type'])) ?></td>
                                <td style="padding: 12px 16px;">
                                    <?php if ($ord['source'] === 'sign'): ?>
                                        <span class="sign-order-badge" style="font-size: 0.78rem;">🤟 Sign</span>
                                    <?php else: ?>
                                        <span style="color: var(--color-text-muted); font-size: 0.85rem;">📱 Touch</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 12px 16px; font-size: 0.85rem;">
                                    <?= ($ord['payment_method'] === 'cash') ? '💵 Cash / Counter' : '💳 Demo Balance' ?>
                                </td>
                                <td style="padding: 12px 16px; font-weight: 800; color: var(--color-primary);">
                                    <?= e(format_price($ord['total'])) ?>
                                </td>
                                <td style="padding: 12px 16px; text-align: center;">
                                    <span class="badge" style="font-size: 0.8rem; background: <?= $ord['status'] === 'completed' ? '#dcfce7; color: #166534;' : ($ord['status'] === 'ready' ? '#dcfce7; color: #15803d;' : '#fef3c7; color: #b45309;') ?>">
                                        <?= e(__('status_' . $ord['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
