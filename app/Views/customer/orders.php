<?php
/**
 * buna bet (CafeSign) - Customer Order History View
 * Friendly dates, unified status pills, SVG icons, and clean empty state.
 */
?>
<div class="container-focused" style="padding-bottom: var(--space-xl);">
    <!-- User Profile Header Card -->
    <div class="card" style="margin-bottom: var(--space-md); background: linear-gradient(135deg, #ffffff, var(--color-surface-subtle)); border: 1.5px solid var(--color-border);">
        <div class="card-body" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding: 20px;">
            <div style="display: flex; align-items: center; gap: 14px;">
                <div class="empty-state-icon" style="margin: 0; width: 48px; height: 48px; border: 1.5px solid var(--color-primary);">
                    <?= icon('user', 22) ?>
                </div>
                <div>
                    <h1 class="font-display" style="font-size: 1.35rem; font-weight: 700; color: var(--color-secondary); margin: 0 0 2px 0;">
                        <?= e($user['name']) ?>
                    </h1>
                    <span style="font-size: 0.85rem; color: var(--color-text-muted);">
                        <?= e($user['email']) ?>
                    </span>
                </div>
            </div>

            <div style="background: #ffffff; border: 1.5px solid var(--color-border); border-radius: 14px; padding: 8px 16px; text-align: center;">
                <div style="font-size: 0.74rem; color: var(--color-text-muted); font-weight: 700;">Demo Balance</div>
                <div class="tabular-nums" style="font-size: 1.2rem; font-weight: 800; color: var(--color-primary);">
                    <?= e(format_price($user['demo_balance'] ?? 0)) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Orders History Section -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
        <h2 class="font-display" style="font-size: 1.25rem; font-weight: 700; color: var(--color-secondary); margin: 0;">
            My Order History (<?= count($orders) ?>)
        </h2>
        <a href="<?= e(url('/menu')) ?>" class="btn btn-outline btn-sm">
            <?= icon('coffee', 15) ?> <span>New Order</span>
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><?= icon('coffee', 26) ?></div>
            <h3 class="font-display" style="font-size: 1.2rem; font-weight: 700; color: var(--color-secondary); margin-bottom: 6px;">
                No orders yet
            </h3>
            <p style="font-size: 0.9rem; color: var(--color-text-muted); margin-bottom: 18px;">
                Explore our specialty coffee and warm Cinnabon menu to place your first order.
            </p>
            <a href="<?= e(url('/menu')) ?>" class="btn btn-primary">
                <span>Browse Menu</span> <?= icon('arrow-right', 16) ?>
            </a>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 14px;">
            <?php foreach ($orders as $ord): ?>
                <?php $statusMeta = order_status_meta((string)$ord['status'], 'customer'); ?>
                <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border);">
                    <div class="card-body" style="padding: 18px;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; border-bottom: 1px dashed var(--color-border-subtle); padding-bottom: 10px; gap: 10px;">
                            <div>
                                <span class="tabular-nums" style="font-size: 1.1rem; font-weight: 800; color: var(--color-secondary); white-space: nowrap;">
                                    <?= e(short_order_number((string)$ord['order_number'])) ?>
                                </span>
                                <div style="font-size: 0.8rem; color: var(--color-text-muted); margin-top: 2px; display: flex; align-items: center; gap: 6px;">
                                    <?= icon('clock', 13) ?>
                                    <span><?= e(format_friendly_date($ord['created_at'] ?? null)) ?></span>
                                    <span>&middot;</span>
                                    <span><?= e(__('order_type_' . $ord['order_type'])) ?></span>
                                </div>
                            </div>

                            <span class="status-pill <?= e($statusMeta['class']) ?>">
                                <?= icon($statusMeta['icon'], 13) ?>
                                <span><?= e($statusMeta['label']) ?></span>
                            </span>
                        </div>

                        <ul style="list-style: none; padding: 0; margin: 0 0 12px 0; display: flex; flex-direction: column; gap: 6px;">
                            <?php foreach ($ord['items'] as $item): ?>
                                <li style="font-size: 0.92rem; display: flex; justify-content: space-between; color: var(--color-secondary); gap: 8px;">
                                    <span>
                                        <strong class="tabular-nums"><?= (int)$item['quantity'] ?>&times;</strong> <?= e($item['name']) ?>
                                        <?php if (!empty($item['options'])): ?>
                                            <small style="color: var(--color-text-muted);">
                                                (<?= e(implode(', ', array_column($item['options'], 'name'))) ?>)
                                            </small>
                                        <?php endif; ?>
                                    </span>
                                    <span class="tabular-nums" style="font-weight: 700; color: var(--color-text-muted); font-size: 0.88rem; white-space: nowrap;">
                                        <?= e(format_price((float)$item['unit_price'] * (int)$item['quantity'])) ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 10px; border-top: 1px solid var(--color-border-subtle); flex-wrap: wrap; gap: 10px;">
                            <div>
                                <span style="font-size: 0.85rem; color: var(--color-text-muted);">Total: </span>
                                <strong class="tabular-nums" style="font-size: 1.1rem; color: var(--color-primary);"><?= e(format_price($ord['total'])) ?></strong>
                            </div>

                            <div style="display: flex; gap: 8px;">
                                <a
                                    href="<?= e(url('/order/' . $ord['order_number'] . ($ord['guest_token'] ? '?token=' . urlencode($ord['guest_token']) : ''))) ?>"
                                    class="btn btn-outline btn-sm"
                                >
                                    <?= icon('receipt', 15) ?> <span>Order Details</span>
                                </a>

                                <form action="<?= e(url('/customer/reorder/' . $ord['order_number'])) ?>" method="POST" style="display: inline; margin: 0;">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-primary btn-sm" style="font-weight: 700;">
                                        <?= icon('rotate-ccw', 15) ?> <span>Re-order</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
