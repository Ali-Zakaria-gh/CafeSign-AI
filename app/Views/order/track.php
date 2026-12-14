<?php
/**
 * buna bet (CafeSign) - Order Tracking Search View
 */
$recentOrders = \App\Core\Session::get('_recent_orders', []);
?>
<div class="container-focused" style="padding-bottom: var(--space-xl);">
    <!-- Page Header -->
    <div style="margin-bottom: var(--space-md); text-align: center;">
        <div class="empty-state-icon" style="margin-bottom: 10px;">
            <?= icon('search', 24) ?>
        </div>
        <h1 class="font-display" style="font-size: 1.7rem; font-weight: 700; color: var(--color-secondary); margin: 0 0 6px 0;">
            Track Your Order
        </h1>
        <p style="font-size: 0.92rem; color: var(--color-text-muted); line-height: 1.5; margin: 0;">
            Enter your order number to follow live preparation status.
        </p>
    </div>

    <!-- Search Form Card -->
    <div class="card track-search-card" style="margin-bottom: var(--space-lg);">
        <div class="card-body">
            <form action="<?= e(url('/orders/track')) ?>" method="GET">
                <div class="form-group" style="margin-bottom: var(--space-md);">
                    <label for="orderNumberInput" class="form-label" style="font-weight: 700;">
                        Order Number
                    </label>
                    <input
                        type="text"
                        id="orderNumberInput"
                        name="order_number"
                        class="form-control tabular-nums"
                        placeholder="1001"
                        required
                        autofocus
                        style="font-size: 1.05rem; font-weight: 700; letter-spacing: 0.5px; min-height: 48px;"
                    >
                    <small style="display: block; color: var(--color-text-muted); margin-top: 4px; font-size: 0.8rem;">
                        Find this on your receipt (e.g. 1001 or CS-261117-E2F8).
                    </small>
                </div>

                <div class="form-group" style="margin-bottom: var(--space-lg);">
                    <label for="tokenInput" class="form-label" style="font-weight: 700;">
                        Guest Security Token (Optional)
                    </label>
                    <input
                        type="text"
                        id="tokenInput"
                        name="token"
                        class="form-control"
                        placeholder="Required for guest orders opened on another device"
                        style="font-size: 0.9rem; font-family: monospace; min-height: 44px;"
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block" style="min-height: 50px;">
                    <?= icon('search', 18) ?> <span>Find Order</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Recent Session Orders -->
    <?php if (!empty($recentOrders)): ?>
        <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border);">
            <div class="card-body" style="padding: 18px;">
                <h2 class="font-display" style="font-size: 1.05rem; font-weight: 700; margin: 0 0 12px 0; color: var(--color-secondary); display: flex; align-items: center; gap: 8px;">
                    <?= icon('clock', 16) ?> <span>Recent Orders on This Device</span>
                </h2>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <?php foreach (array_reverse($recentOrders) as $ordNum): ?>
                        <a
                            href="<?= e(url('/order/' . $ordNum)) ?>"
                            class="btn btn-outline btn-block"
                            style="display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; font-weight: 700;"
                        >
                            <span class="tabular-nums">#<?= e($ordNum) ?></span>
                            <span style="font-size: 0.82rem; color: var(--color-primary); font-weight: 800; display: inline-flex; align-items: center; gap: 4px;">
                                <span>View Live Status</span> <?= icon('arrow-right', 14) ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
