<?php
/**
 * buna bet (CafeSign) - Administrator Portal Overview View
 * Includes KPIs, SVG Sales-Over-Time & Touch-vs-Sign Donut charts,
 * balanced Top Selling & Recent Orders panels, and Archive Stale / Reset Demo actions.
 */
$touchCnt = (int)($totalTouchOrders ?? 0);
$signCnt  = (int)($totalSignOrders ?? 0);
$sumSource = max(1, $touchCnt + $signCnt);
$signPct = round(($signCnt / $sumSource) * 100);
$touchPct = 100 - $signPct;

$daily = $dailySales ?? [];
$maxRev = 1.0;
foreach ($daily as $d) {
    if ((float)$d['rev'] > $maxRev) $maxRev = (float)$d['rev'];
}
?>
<div style="margin-bottom: var(--space-md);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 class="font-display" style="font-size: 1.7rem; font-weight: 700; color: var(--color-secondary); margin: 0 0 4px 0;">
                buna bet Operations Overview
            </h1>
            <p style="font-size: 0.9rem; color: var(--color-text-muted); margin: 0;">
                Sales performance, live order channels, and queue maintenance.
            </p>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
            <a href="<?= e(url('/admin/menu')) ?>" class="btn btn-sm btn-primary">
                <?= icon('plus', 15) ?> <span>Add Menu Item</span>
            </a>
            <a href="<?= e(url('/admin/reports/export.csv')) ?>" class="btn btn-sm btn-outline" style="background: #ffffff;">
                <?= icon('download', 15) ?> <span>Export CSV</span>
            </a>
            <?php if (($staleOrdersCount ?? 0) > 0): ?>
                <form
                    action="<?= e(url('/admin/orders/archive-stale')) ?>"
                    method="POST"
                    style="margin: 0;"
                    data-confirm="Archive <?= (int)$staleOrdersCount ?> stale active order(s) older than 12 hours?"
                    data-confirm-title="Archive Stale Orders"
                    data-confirm-ok="Archive Now"
                >
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline" style="background: #ffffff; color: var(--color-warning); border-color: var(--color-warning-border);">
                        <?= icon('archive', 15) ?> <span>Archive Stale (<?= (int)$staleOrdersCount ?>)</span>
                    </button>
                </form>
            <?php endif; ?>
            <?php if (is_demo_mode()): ?>
                <form
                    action="<?= e(url('/admin/demo/reset')) ?>"
                    method="POST"
                    style="margin: 0;"
                    data-confirm="Reset demo customer balance to 100.00 SAR and clear all active demo orders?"
                    data-confirm-title="Reset Demo Data"
                    data-confirm-ok="Reset Demo"
                    data-confirm-danger="1"
                >
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline" style="background: #ffffff; color: var(--color-danger); border-color: var(--color-danger-border);">
                        <?= icon('rotate-ccw', 15) ?> <span>Reset Demo Data</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="dashboard-stats" style="margin-bottom: var(--space-md);">
    <div class="stat-box" style="border-top: 4px solid var(--color-primary);">
        <div class="stat-label" style="display:flex;align-items:center;gap:6px;"><?= icon('banknote', 15) ?> <span>Completed Sales</span></div>
        <div class="stat-value tabular-nums"><?= e(format_price($totalRevenue)) ?></div>
        <div style="font-size: 0.78rem; color: var(--color-text-muted);">Simulated demo wallet &amp; cash</div>
    </div>

    <div class="stat-box" style="border-top: 4px solid var(--color-secondary);">
        <div class="stat-label" style="display:flex;align-items:center;gap:6px;"><?= icon('receipt', 15) ?> <span>Total Orders</span></div>
        <div class="stat-value tabular-nums" style="color: var(--color-secondary);"><?= (int)$totalOrders ?></div>
        <div style="font-size: 0.78rem; color: var(--color-text-muted);">Touch &amp; Sign Language</div>
    </div>

    <div class="stat-box" style="border-top: 4px solid #d97706;">
        <div class="stat-label" style="display:flex;align-items:center;gap:6px;"><?= icon('hand', 15) ?> <span>Sign Orders</span></div>
        <div class="stat-value tabular-nums" style="color: var(--color-warning);"><?= (int)$totalSignOrders ?></div>
        <div style="font-size: 0.78rem; color: var(--color-text-muted);"><?= $signPct ?>% of total volume</div>
    </div>

    <div class="stat-box" style="border-top: 4px solid var(--color-success);">
        <div class="stat-label" style="display:flex;align-items:center;gap:6px;"><?= icon('users', 15) ?> <span>Registered Customers</span></div>
        <div class="stat-value tabular-nums" style="color: var(--color-success);"><?= (int)$totalCustomers ?></div>
        <div style="font-size: 0.78rem; color: var(--color-text-muted);">Verified accounts</div>
    </div>
</div>

<!-- Analytics Charts Row: Sales Over Time + Touch vs Sign Donut -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-md); margin-bottom: var(--space-md);">
    <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border);">
        <div class="card-body" style="padding: 18px;">
            <h2 class="font-display" style="font-size: 1.15rem; font-weight: 700; color: var(--color-secondary); margin: 0 0 12px 0;">
                Sales Over Time (Last 7 Days)
            </h2>
            <?php if (empty($daily)): ?>
                <p style="color: var(--color-text-muted); font-size: 0.88rem; margin: 24px 0; text-align: center;">No recent daily sales data yet.</p>
            <?php else: ?>
                <div style="display: flex; align-items: flex-end; gap: 10px; height: 150px; padding-top: 12px;">
                    <?php foreach ($daily as $d): ?>
                        <?php $hPct = max(8, (int)round(((float)$d['rev'] / $maxRev) * 100)); ?>
                        <div style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 6px; height: 100%; justify-content: flex-end;">
                            <span class="tabular-nums" style="font-size: 0.7rem; font-weight: 700; color: var(--color-primary-dark);">
                                <?= (int)round((float)$d['rev']) ?>
                            </span>
                            <div style="width: 100%; max-width: 38px; height: <?= $hPct ?>%; background: linear-gradient(180deg, #b5532b 0%, #d97706 100%); border-radius: 8px 8px 4px 4px;"></div>
                            <span style="font-size: 0.7rem; color: var(--color-text-muted); white-space: nowrap;">
                                <?= e(date('M j', strtotime($d['day']))) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border);">
        <div class="card-body" style="padding: 18px;">
            <h2 class="font-display" style="font-size: 1.15rem; font-weight: 700; color: var(--color-secondary); margin: 0 0 14px 0;">
                Touch vs Sign Language Orders
            </h2>
            <div style="display: flex; align-items: center; gap: 22px; flex-wrap: wrap;">
                <?php
                $circ = 2 * M_PI * 42;
                $signArc = ($signPct / 100) * $circ;
                ?>
                <svg width="116" height="116" viewBox="0 0 116 116" aria-label="Touch vs Sign Orders Chart">
                    <circle cx="58" cy="58" r="42" fill="none" stroke="#f1e4d3" stroke-width="16"></circle>
                    <circle cx="58" cy="58" r="42" fill="none" stroke="#b5532b" stroke-width="16"
                        stroke-dasharray="<?= number_format($signArc, 2, '.', '') ?> <?= number_format($circ, 2, '.', '') ?>"
                        transform="rotate(-90 58 58)" stroke-linecap="round"></circle>
                    <text x="58" y="62" text-anchor="middle" font-size="16" font-weight="800" fill="#2a1608"><?= $signPct ?>%</text>
                </svg>
                <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.88rem;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 12px; height: 12px; border-radius: 999px; background: #b5532b; display: inline-block;"></span>
                        <span>Sign Language (ASL): <strong class="tabular-nums"><?= $signCnt ?></strong> (<?= $signPct ?>%)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 12px; height: 12px; border-radius: 999px; background: #f1e4d3; border: 1px solid #d4bfa9; display: inline-block;"></span>
                        <span>Touch Ordering: <strong class="tabular-nums"><?= $touchCnt ?></strong> (<?= $touchPct ?>%)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Balanced Two-Column Layout: Top Selling Items & Recent Orders -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: var(--space-md); align-items: stretch; margin-bottom: var(--space-xl);">
    <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border); display: flex; flex-direction: column;">
        <div class="card-body" style="padding: 18px; flex: 1; display: flex; flex-direction: column;">
            <h2 class="font-display" style="font-size: 1.15rem; font-weight: 700; color: var(--color-secondary); margin: 0 0 12px 0; border-bottom: 1px solid var(--color-border); padding-bottom: 8px;">
                Top Selling Items
            </h2>

            <?php if (empty($topItems)): ?>
                <div class="empty-state" style="border: none; padding: 24px 0;">
                    <p style="color: var(--color-text-muted); font-size: 0.9rem; margin: 0;">Not enough completed sales yet.</p>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php foreach ($topItems as $top): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px dashed var(--color-border-subtle); gap: 10px;">
                            <strong style="font-size: 0.94rem; color: var(--color-secondary);">
                                <?= e($top['name_en']) ?>
                            </strong>
                            <div style="text-align: end; white-space: nowrap;">
                                <span class="badge tabular-nums" style="background: var(--color-surface-subtle); color: var(--color-primary-dark); font-weight: 800;">
                                    <?= (int)$top['qty'] ?> sold
                                </span>
                                <div class="tabular-nums" style="font-size: 0.8rem; font-weight: 700; color: var(--color-primary); margin-top: 2px;">
                                    <?= e(format_price($top['revenue'])) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border); display: flex; flex-direction: column;">
        <div class="card-body" style="padding: 18px; flex: 1; display: flex; flex-direction: column;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid var(--color-border); padding-bottom: 8px;">
                <h2 class="font-display" style="font-size: 1.15rem; font-weight: 700; color: var(--color-secondary); margin: 0;">
                    Recent Orders
                </h2>
                <a href="<?= e(url('/admin/reports')) ?>" style="font-size: 0.82rem; font-weight: 700; color: var(--color-primary); display: inline-flex; align-items: center; gap: 4px;">
                    <span>Full History</span> <?= icon('arrow-right', 14) ?>
                </a>
            </div>

            <?php if (empty($recentOrders)): ?>
                <div class="empty-state" style="border: none; padding: 24px 0;">
                    <p style="color: var(--color-text-muted); font-size: 0.9rem; margin: 0;">No orders recorded yet.</p>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <?php foreach ($recentOrders as $ro): ?>
                        <?php $stMeta = order_status_meta((string)$ro['status'], 'admin'); ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 9px 12px; background: var(--color-surface-subtle); border-radius: 12px; gap: 10px;">
                            <div style="min-width: 0;">
                                <span class="tabular-nums" style="font-weight: 800; font-size: 0.92rem; color: var(--color-secondary); white-space: nowrap;">
                                    <?= e(short_order_number((string)$ro['order_number'])) ?>
                                </span>
                                <div style="font-size: 0.78rem; color: var(--color-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    <?= e($ro['customer_name'] ?? 'Guest') ?> &middot; <?= e($ro['source'] === 'sign' ? 'Signed' : 'Touch') ?>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
                                <strong class="tabular-nums" style="font-size: 0.88rem; color: var(--color-primary);">
                                    <?= e(format_price($ro['total'])) ?>
                                </strong>
                                <span class="status-pill <?= e($stMeta['class']) ?>">
                                    <?= icon($stMeta['icon'], 12) ?> <span><?= e($stMeta['label']) ?></span>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
