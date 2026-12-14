<?php
/**
 * buna bet (CafeSign) - Checkout & Order Review View
 * Desktop 2-column layout (items/options left, sticky summary right),
 * 44px+ steppers, SVG icons, brand-toned payment summary, and clean pluralization.
 */
?>
<style>
    .checkout-grid {
        display: grid;
        grid-template-columns: 1.25fr 0.75fr;
        gap: 20px;
        align-items: start;
    }
    @media (max-width: 860px) {
        .checkout-grid {
            grid-template-columns: 1fr;
        }
    }
    .checkout-sticky {
        position: sticky;
        top: calc(var(--header-height) + 16px);
    }
</style>

<div class="container-wide" style="padding-bottom: var(--space-xl);">
    <!-- Page Header -->
    <div style="margin-bottom: var(--space-md);">
        <h1 class="font-display" style="font-size: 1.75rem; font-weight: 700; color: var(--color-secondary); margin: 0 0 4px 0;">
            Review &amp; Place Order
        </h1>
        <p style="font-size: 0.92rem; color: var(--color-text-muted); margin: 0;">
            Check your items, choose dining preference, and confirm payment.
        </p>
    </div>

    <div class="checkout-grid">
        <!-- LEFT COLUMN: Cart Items + Order Type + Payment Method -->
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <!-- 1. Cart Items Breakdown -->
            <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border);">
                <div class="card-body" style="padding: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1.5px solid var(--color-border-subtle);">
                        <h2 class="font-display" style="font-size: 1.2rem; font-weight: 700; margin: 0; color: var(--color-secondary);">
                            Your Order Cart
                        </h2>
                        <span class="badge tabular-nums" style="background: var(--color-surface-subtle); color: var(--color-primary-dark); font-weight: 800;">
                            <?= e(pluralize((int)$cart['count'], 'item')) ?>
                        </span>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 14px;">
                        <?php foreach ($cart['items'] as $item): ?>
                            <?php
                                $humanNote = humanize_asl_note($item['notes'] ?? '');
                            ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 14px; border-bottom: 1px dashed var(--color-border-subtle); gap: 12px; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 180px;">
                                    <div style="font-weight: 800; font-size: 1.02rem; color: var(--color-secondary);">
                                        <?= e($item['name']) ?>
                                    </div>

                                    <?php if (!empty($item['options'])): ?>
                                        <div style="display: flex; flex-wrap: wrap; gap: 5px; margin: 5px 0;">
                                            <?php foreach ($item['options'] as $opt): ?>
                                                <span class="option-tag" style="font-size: 0.76rem;">
                                                    <?= e($opt['name']) ?>
                                                    <?php if ((float)$opt['price_change'] > 0): ?>
                                                        <small style="color: var(--color-primary); font-weight: 700;">(+<?= e(format_price($opt['price_change'])) ?>)</small>
                                                    <?php endif; ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($humanNote !== ''): ?>
                                        <div style="font-size: 0.8rem; color: var(--color-text-muted); margin-top: 3px;">
                                            Note: <?= e($humanNote) ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="tabular-nums" style="font-size: 0.84rem; color: var(--color-text-muted); margin-top: 4px;">
                                        <?= e(format_price($item['unit_price'])) ?> &times; <?= (int)$item['quantity'] ?>
                                    </div>
                                </div>

                                <!-- 44px+ Stepper & Remove Button -->
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        <form action="<?= e(url('/cart/update')) ?>" method="POST" style="display: inline; margin: 0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="unique_key" value="<?= e($item['unique_key']) ?>">
                                            <input type="hidden" name="quantity" value="<?= (int)$item['quantity'] - 1 ?>">
                                            <button type="submit" class="btn btn-outline" style="width: 44px; min-width: 44px; height: 44px; padding: 0;" aria-label="Decrease quantity">
                                                <?= icon('minus', 16) ?>
                                            </button>
                                        </form>

                                        <span class="tabular-nums" style="font-weight: 800; font-size: 1rem; min-width: 24px; text-align: center;">
                                            <?= (int)$item['quantity'] ?>
                                        </span>

                                        <form action="<?= e(url('/cart/update')) ?>" method="POST" style="display: inline; margin: 0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="unique_key" value="<?= e($item['unique_key']) ?>">
                                            <input type="hidden" name="quantity" value="<?= (int)$item['quantity'] + 1 ?>">
                                            <button type="submit" class="btn btn-outline" style="width: 44px; min-width: 44px; height: 44px; padding: 0;" aria-label="Increase quantity">
                                                <?= icon('plus', 16) ?>
                                            </button>
                                        </form>
                                    </div>

                                    <div class="tabular-nums" style="font-weight: 800; font-size: 1.05rem; color: var(--color-primary); min-width: 82px; text-align: end;">
                                        <?= e(format_price($item['line_total'])) ?>
                                    </div>

                                    <form action="<?= e(url('/cart/remove')) ?>" method="POST" style="display: inline; margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="unique_key" value="<?= e($item['unique_key']) ?>">
                                        <button type="submit" class="btn btn-outline" style="width: 44px; min-width: 44px; height: 44px; padding: 0; color: var(--color-danger); border-color: var(--color-danger-border);" title="Remove item" aria-label="Remove item">
                                            <?= icon('trash', 16) ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- 2. Checkout Form (Order Type + Notes + Payment Method) -->
            <form id="checkoutMainForm" action="<?= e(url('/checkout/submit')) ?>" method="POST" style="display: flex; flex-direction: column; gap: 16px;">
                <?= csrf_field() ?>

                <!-- Order Type (Dine-in vs Takeaway) -->
                <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border);">
                    <div class="card-body" style="padding: 20px;">
                        <label class="form-label" style="font-size: 1rem; font-weight: 800; margin-bottom: 12px; display: block; color: var(--color-secondary);">
                            Order Type
                        </label>

                        <div class="order-type-cards" style="margin-bottom: 16px;">
                            <label class="order-type-card">
                                <input type="radio" name="order_type" value="dine_in" checked>
                                <div style="color: var(--color-primary); margin-bottom: 6px;"><?= icon('utensils', 24) ?></div>
                                <div style="font-weight: 800; font-size: 0.95rem; color: var(--color-secondary);"><?= e(__('order_type_dine_in')) ?></div>
                            </label>

                            <label class="order-type-card">
                                <input type="radio" name="order_type" value="takeaway">
                                <div style="color: var(--color-primary); margin-bottom: 6px;"><?= icon('shopping-bag', 24) ?></div>
                                <div style="font-weight: 800; font-size: 0.95rem; color: var(--color-secondary);"><?= e(__('order_type_takeaway')) ?></div>
                            </label>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="orderNotes" class="form-label" style="font-weight: 700;">
                                Special Preparation Notes (Optional)
                            </label>
                            <textarea
                                id="orderNotes"
                                name="notes"
                                class="form-control"
                                rows="2"
                                placeholder="E.g. extra hot, less ice, allergy info..."
                            ></textarea>
                        </div>
                    </div>
                </div>

                <!-- Payment Method Selection -->
                <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border);">
                    <div class="card-body" style="padding: 20px;">
                        <label class="form-label" style="font-size: 1rem; font-weight: 800; margin-bottom: 12px; display: block; color: var(--color-secondary);">
                            Payment Method
                        </label>

                        <div class="payment-method-cards">
                            <label class="payment-method-card" id="cardDemoBalance">
                                <input type="radio" name="payment_method" value="demo_balance" checked onchange="handlePaymentMethodChange(this.value)">
                                <div class="payment-method-icon" style="color: var(--color-primary);">
                                    <?= icon('credit-card', 22) ?>
                                </div>
                                <div style="flex: 1;">
                                    <div style="font-weight: 800; font-size: 0.95rem; color: var(--color-secondary);">Demo Balance</div>
                                    <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-top: 2px;">
                                        Available Demo Balance: <strong class="tabular-nums" style="color: var(--color-primary);"><?= e(format_price($currentBalance)) ?></strong>
                                    </div>
                                </div>
                            </label>

                            <label class="payment-method-card" id="cardCash">
                                <input type="radio" name="payment_method" value="cash" onchange="handlePaymentMethodChange(this.value)">
                                <div class="payment-method-icon" style="color: var(--color-primary);">
                                    <?= icon('banknote', 22) ?>
                                </div>
                                <div style="flex: 1;">
                                    <div style="font-weight: 800; font-size: 0.95rem; color: var(--color-secondary);">Cash at Counter</div>
                                    <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-top: 2px;">
                                        Pay at the counter when picking up your order.
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- RIGHT COLUMN: Sticky Order Summary & Place Order CTA -->
        <div class="checkout-sticky">
            <div id="demoBalanceSummary" class="card" style="margin-bottom: 16px; border: 1.5px solid <?= $isAffordable ? 'var(--color-border)' : 'var(--color-danger-border)' ?>; background: <?= $isAffordable ? '#ffffff' : 'var(--color-danger-bg)' ?>;">
                <div class="card-body" style="padding: 22px;">
                    <h3 class="font-display" style="font-size: 1.2rem; font-weight: 700; margin: 0 0 6px 0; color: var(--color-secondary);">
                        Order Summary
                    </h3>
                    <p style="font-size: 0.82rem; color: var(--color-text-muted); margin: 0 0 16px 0;">
                        Simulated demo wallet for prototype testing.
                    </p>

                    <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.94rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--color-text-muted);">Available Demo Balance</span>
                            <strong class="tabular-nums"><?= e(format_price($currentBalance)) ?></strong>
                        </div>

                        <div style="display: flex; justify-content: space-between; color: var(--color-primary-dark);">
                            <span>Order Total (<?= e(pluralize((int)$cart['count'], 'item')) ?>)</span>
                            <strong class="tabular-nums">- <?= e(format_price($total)) ?></strong>
                        </div>

                        <div style="display: flex; justify-content: space-between; padding-top: 10px; border-top: 1.5px dashed var(--color-border); font-weight: 800; font-size: 1.15rem; color: <?= $isAffordable ? 'var(--color-success)' : 'var(--color-danger)' ?>;">
                            <span>Remaining After Order</span>
                            <span class="tabular-nums"><?= e(format_price($balanceAfter)) ?></span>
                        </div>
                    </div>

                    <?php if (!$isAffordable): ?>
                        <div id="balanceAlert" class="alert alert-error" style="margin-top: 14px; margin-bottom: 0;">
                            <?= icon('alert-triangle', 17) ?>
                            <span>Insufficient demo balance. Switch to Cash at Counter.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div id="cashSummary" class="card" style="margin-bottom: 16px; border: 1.5px solid var(--color-accent-border); background: var(--color-primary-light); display: none;">
                <div class="card-body" style="padding: 22px;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px; color: var(--color-primary-dark);">
                        <?= icon('banknote', 22) ?>
                        <h3 class="font-display" style="font-size: 1.15rem; font-weight: 700; margin: 0;">
                            Cash at Counter
                        </h3>
                    </div>
                    <p style="font-size: 0.88rem; color: var(--color-secondary); line-height: 1.5; margin: 0 0 8px 0;">
                        Total due at counter: <strong class="tabular-nums"><?= e(format_price($total)) ?></strong>
                    </p>
                    <div style="font-size: 0.82rem; font-weight: 700; color: var(--color-primary);">
                        Your order will enter the kitchen queue immediately.
                    </div>
                </div>
            </div>

            <button
                id="btnSubmitCheckout"
                type="submit"
                form="checkoutMainForm"
                class="btn btn-primary btn-lg btn-block"
                style="min-height: 52px; font-weight: 800;"
                <?= !$isAffordable ? 'disabled style="opacity: 0.5; cursor: not-allowed;"' : '' ?>
            >
                <?= icon('check-circle', 18) ?> <span>Place Order (<?= e(format_price($total)) ?>)</span>
            </button>
        </div>
    </div>
</div>

<script>
function handlePaymentMethodChange(method) {
    const isAffordable = <?= $isAffordable ? 'true' : 'false' ?>;
    const demoBox = document.getElementById('demoBalanceSummary');
    const cashBox = document.getElementById('cashSummary');
    const submitBtn = document.getElementById('btnSubmitCheckout');

    if (method === 'cash') {
        if (demoBox) demoBox.style.display = 'none';
        if (cashBox) cashBox.style.display = 'block';
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.style.cursor = 'pointer';
        }
    } else {
        if (demoBox) demoBox.style.display = 'block';
        if (cashBox) cashBox.style.display = 'none';
        if (submitBtn) {
            submitBtn.disabled = !isAffordable;
            submitBtn.style.opacity = isAffordable ? '1' : '0.5';
            submitBtn.style.cursor = isAffordable ? 'pointer' : 'not-allowed';
        }
    }
}
</script>
