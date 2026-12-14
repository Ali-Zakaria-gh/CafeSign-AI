<?php
/**
 * buna bet (CafeSign) - Cashier Counter Terminal View
 * Content-fitted cards, Payment badges + Mark as Paid, single ASL tag,
 * human elapsed timers (frozen for terminal orders), and confirm-dialog Cancel.
 */
$filter = $currentFilter ?? 'all';
$allCounts = [
    'all'          => count($orders),
    'pending_cash' => 0,
    'active'       => 0,
    'received'     => 0,
    'preparing'    => 0,
    'ready'        => 0,
    'completed'    => 0,
];
foreach ($orders as $o) {
    if (($o['payment_status'] ?? '') === 'pending' && $o['status'] !== 'cancelled') $allCounts['pending_cash']++;
    if (in_array($o['status'], ['received', 'preparing', 'ready'], true)) $allCounts['active']++;
    if (isset($allCounts[$o['status']])) $allCounts[$o['status']]++;
}
?>
<div style="margin-bottom: var(--space-md);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 class="font-display" style="font-size: 1.65rem; font-weight: 700; color: var(--color-secondary); margin: 0 0 4px 0;">
                Cashier Counter Terminal
            </h1>
            <p style="font-size: 0.9rem; color: var(--color-text-muted); margin: 0;">
                Signed in as <strong><?= e($user['name']) ?></strong> &middot; Live Counter Queue
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 8px;">
            <button type="button" id="btnToggleSound" class="btn btn-sm btn-outline" onclick="toggleCashierSound()" style="background: #ffffff;">
                <?= icon('volume-2', 16) ?> <span>Sound On</span>
            </button>
            <span class="badge" style="background: var(--color-success-bg); color: var(--color-success); border: 1px solid var(--color-success-border); padding: 8px 14px; font-weight: 700;">
                <?= icon('refresh', 14) ?> <span>Live Polling</span>
            </span>
        </div>
    </div>
</div>

<!-- Metric Tiles -->
<div class="dashboard-stats" style="margin-bottom: var(--space-md);">
    <div class="stat-box">
        <div class="stat-label" style="display:flex;align-items:center;gap:6px;"><?= icon('clock', 15) ?> <span>Active Queue</span></div>
        <div class="stat-value tabular-nums" id="statActive"><?= (int)($stats['active_orders'] ?? 0) ?></div>
        <div style="font-size: 0.78rem; color: var(--color-text-muted);">In kitchen &amp; ready</div>
    </div>

    <div class="stat-box" style="border-inline-start: 4px solid var(--color-primary);">
        <div class="stat-label" style="display:flex;align-items:center;gap:6px;"><?= icon('hand', 15) ?> <span>Sign Orders</span></div>
        <div class="stat-value tabular-nums" id="statSign" style="color: var(--color-primary);"><?= (int)($stats['sign_orders'] ?? 0) ?></div>
        <div style="font-size: 0.78rem; color: var(--color-text-muted);">ASL accessibility track</div>
    </div>

    <div class="stat-box" style="border-inline-start: 4px solid var(--color-danger);">
        <div class="stat-label" style="display:flex;align-items:center;gap:6px;"><?= icon('banknote', 15) ?> <span>Pending Payment</span></div>
        <div class="stat-value tabular-nums" id="statPendingCash" style="color: var(--color-danger);"><?= (int)($stats['pending_cash_orders'] ?? 0) ?></div>
        <div style="font-size: 0.78rem; color: var(--color-text-muted);">Collect at counter</div>
    </div>

    <div class="stat-box" style="border-inline-start: 4px solid var(--color-success);">
        <div class="stat-label" style="display:flex;align-items:center;gap:6px;"><?= icon('check-circle', 15) ?> <span>Completed Today</span></div>
        <div class="stat-value tabular-nums" id="statCompleted" style="color: var(--color-success);"><?= (int)($stats['completed_today'] ?? 0) ?></div>
        <div class="tabular-nums" style="font-size: 0.78rem; color: var(--color-text-muted);">Total: <strong><?= e(format_price($stats['today_revenue'] ?? 0)) ?></strong></div>
    </div>
</div>

<!-- Filter Chips with Counts -->
<div class="filter-pill-nav" style="margin-bottom: var(--space-md);">
    <?php
    $filters = [
        'all'          => 'All',
        'pending_cash' => 'Pending Payment',
        'active'       => 'Active',
        'received'     => 'Sent to Kitchen',
        'preparing'    => 'Preparing',
        'ready'        => 'Ready',
        'completed'    => 'Completed',
    ];
    foreach ($filters as $fKey => $fLabel):
    ?>
        <a href="<?= e(url('/staff/cashier?filter=' . $fKey)) ?>" class="filter-pill <?= $filter === $fKey ? 'active' : '' ?>">
            <span><?= e($fLabel) ?></span>
            <?php if ($filter === 'all' || $filter === $fKey): ?>
                <span class="tabular-nums" style="opacity: 0.8; margin-inline-start: 4px;">(<?= $filter === $fKey ? count($orders) : ($allCounts[$fKey] ?? 0) ?>)</span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Queue Orders Grid (Content-Fitted Cards) -->
<?php if (empty($orders)): ?>
    <div class="empty-state">
        <div class="empty-state-icon"><?= icon('coffee', 26) ?></div>
        <h2 class="font-display" style="font-size: 1.25rem; color: var(--color-secondary); margin-bottom: 6px;">
            No orders in this queue
        </h2>
        <p style="font-size: 0.9rem; color: var(--color-text-muted); margin: 0;">
            New touch and sign language orders will appear automatically within 3 seconds.
        </p>
    </div>
<?php else: ?>
    <div class="staff-queue-grid" id="cashierQueueGrid" style="align-items: start;">
        <?php foreach ($orders as $ord): ?>
            <?php
            $isTerminal = in_array($ord['status'], ['completed', 'cancelled'], true);
            $elapsed = format_elapsed((int)($ord['elapsed_seconds'] ?? 0), $isTerminal);
            $statusMeta = order_status_meta((string)$ord['status'], 'cashier');
            $isPaid = ($ord['payment_status'] ?? '') === 'paid';
            $payMethodLabel = ($ord['payment_method'] ?? '') === 'cash' ? 'Cash' : 'Demo Wallet';
            $humanOrderNote = humanize_asl_note($ord['notes'] ?? '');
            ?>
            <article class="card" id="order-card-<?= e($ord['order_number']) ?>" style="background: #ffffff; border: 1.5px solid var(--color-border); display: flex; flex-direction: column;">
                <div class="card-body" style="padding: 16px; display: flex; flex-direction: column; gap: 10px; flex: 1;">
                    <!-- 1. Order Number + Elapsed Timer -->
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                        <span class="tabular-nums" style="font-size: 1.2rem; font-weight: 800; color: var(--color-secondary); white-space: nowrap;">
                            <?= e(short_order_number((string)$ord['order_number'])) ?>
                        </span>

                        <?php if ($isTerminal): ?>
                            <span class="timer-pill timer-done">
                                <?= icon('check', 13) ?> <span><?= e($ord['status'] === 'cancelled' ? 'Cancelled' : 'Completed') ?></span>
                            </span>
                        <?php else: ?>
                            <span class="timer-pill timer-<?= e($elapsed['urgency']) ?>" data-created-at="<?= e($ord['created_at_iso'] ?? '') ?>">
                                <?= icon('clock', 13) ?> <span><?= e($elapsed['label']) ?></span>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- 2. Customer & Order Type -->
                    <div style="font-size: 0.84rem; color: var(--color-text-muted); font-weight: 600;">
                        <?= e($ord['customer_name'] ?? 'Guest Customer') ?> &middot; <?= e(__('order_type_' . $ord['order_type'])) ?>
                    </div>

                    <!-- 3. Payment Badge + ASL Badge (Single Badge) -->
                    <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                        <?php if ($isPaid): ?>
                            <span class="badge" style="background: var(--color-success-bg); color: var(--color-success); border: 1px solid var(--color-success-border); font-weight: 700;">
                                <?= icon('check-circle', 13) ?> <span>Paid &middot; <?= e($payMethodLabel) ?></span>
                            </span>
                        <?php else: ?>
                            <span class="badge" style="background: var(--color-danger-bg); color: var(--color-danger); border: 1px solid var(--color-danger-border); font-weight: 700;">
                                <?= icon('alert-triangle', 13) ?> <span>Unpaid &middot; <?= e($payMethodLabel) ?></span>
                            </span>
                        <?php endif; ?>

                        <?php if ($ord['source'] === 'sign'): ?>
                            <span class="badge" style="background: var(--color-honey); color: var(--color-secondary); border: 1px solid #ead18d; font-weight: 800;">
                                <?= icon('hand', 13) ?> <span>Signed</span>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Unpaid Cash Action -->
                    <?php if (($ord['payment_status'] ?? '') === 'pending' && $ord['status'] !== 'cancelled'): ?>
                        <form action="<?= e(url('/staff/order/collect-cash')) ?>" method="POST" style="margin: 0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="order_number" value="<?= e($ord['order_number']) ?>">
                            <button type="submit" class="btn btn-sm btn-block" style="background: var(--color-success); color: #ffffff; border: none; font-weight: 700;">
                                <?= icon('banknote', 15) ?> <span>Mark as Paid (<?= e(format_price($ord['total'])) ?>)</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <!-- 4. Items List -->
                    <div style="border-top: 1px dashed var(--color-border); border-bottom: 1px dashed var(--color-border); padding: 10px 0;">
                        <ul style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 6px;">
                            <?php foreach ($ord['items'] as $it): ?>
                                <?php $itemNote = humanize_asl_note($it['notes'] ?? ''); ?>
                                <li style="font-size: 0.9rem; color: var(--color-secondary);">
                                    <div style="display: flex; justify-content: space-between; gap: 8px;">
                                        <span>
                                            <strong class="tabular-nums"><?= (int)$it['quantity'] ?>&times;</strong> <?= e($it['name']) ?>
                                        </span>
                                        <span class="tabular-nums" style="font-weight: 700; color: var(--color-text-muted); font-size: 0.84rem; white-space: nowrap;">
                                            <?= e(format_price((float)$it['unit_price'] * (int)$it['quantity'])) ?>
                                        </span>
                                    </div>
                                    <?php if (!empty($it['options'])): ?>
                                        <div style="font-size: 0.78rem; color: var(--color-text-muted); padding-inline-start: 16px;">
                                            <?= e(implode(' · ', array_column($it['options'], 'name'))) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($itemNote !== ''): ?>
                                        <div style="font-size: 0.78rem; color: var(--color-primary-dark); padding-inline-start: 16px;">
                                            <?= e($itemNote) ?>
                                        </div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($humanOrderNote !== ''): ?>
                            <div style="margin-top: 8px; font-size: 0.8rem; background: var(--color-surface-subtle); padding: 6px 10px; border-radius: 8px; color: var(--color-secondary);">
                                <strong>Note:</strong> <?= e($humanOrderNote) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- 5. Total + Primary Action Pinned Bottom -->
                    <div style="margin-top: auto; display: flex; flex-direction: column; gap: 8px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 0.85rem; color: var(--color-text-muted); font-weight: 600;">Total</span>
                            <strong class="tabular-nums" style="font-size: 1.15rem; color: var(--color-primary);"><?= e(format_price($ord['total'])) ?></strong>
                        </div>

                        <div style="display: flex; gap: 8px; align-items: center;">
                            <?php if ($ord['status'] === 'received'): ?>
                                <span class="status-pill <?= e($statusMeta['class']) ?>" style="flex: 1; justify-content: center; min-height: 44px;">
                                    <?= icon($statusMeta['icon'], 15) ?> <span><?= e($statusMeta['label']) ?></span>
                                </span>
                                <form
                                    action="<?= e(url('/staff/order/status')) ?>"
                                    method="POST"
                                    style="margin: 0;"
                                    data-confirm="Cancel order <?= e(short_order_number((string)$ord['order_number'])) ?>? This cannot be undone."
                                    data-confirm-title="Cancel Order"
                                    data-confirm-ok="Cancel Order"
                                    data-confirm-danger="1"
                                >
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_number" value="<?= e($ord['order_number']) ?>">
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit" class="btn btn-outline btn-sm" style="min-height: 44px; color: var(--color-danger); border-color: var(--color-danger-border);" title="Cancel Order">
                                        <?= icon('x-circle', 15) ?> <span>Cancel</span>
                                    </button>
                                </form>
                            <?php elseif ($ord['status'] === 'preparing'): ?>
                                <span class="status-pill <?= e($statusMeta['class']) ?>" style="width: 100%; justify-content: center; min-height: 44px;">
                                    <?= icon($statusMeta['icon'], 15) ?> <span><?= e($statusMeta['label']) ?></span>
                                </span>
                            <?php elseif ($ord['status'] === 'ready'): ?>
                                <form action="<?= e(url('/staff/order/status')) ?>" method="POST" style="flex: 1; margin: 0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_number" value="<?= e($ord['order_number']) ?>">
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit" class="btn btn-block" style="background: var(--color-success); color: #ffffff; border: none; font-weight: 800;">
                                        <?= icon('check-circle', 16) ?> <span>Complete &amp; Deliver</span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="status-pill <?= e($statusMeta['class']) ?>" style="width: 100%; justify-content: center; min-height: 40px;">
                                    <?= icon($statusMeta['icon'], 14) ?> <span><?= e($statusMeta['label']) ?></span>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
(function() {
    let soundEnabled = true;
    let lastOrderCount = <?= count($orders) ?>;
    let lastQueueVersion = '';

    function playCashierChime() {
        if (!soundEnabled) return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(523.25, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(659.25, ctx.currentTime + 0.15);
            gain.gain.setValueAtTime(0.25, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.45);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(ctx.currentTime);
            osc.stop(ctx.currentTime + 0.45);
        } catch (e) {}
    }

    function pollQueue() {
        if (document.hidden) return;
        const filter = <?= json_encode($filter) ?>;
        const pollUrl = '<?= url('/api/staff/orders/poll?filter=') ?>' + encodeURIComponent(filter) +
            (lastQueueVersion ? '&v=' + encodeURIComponent(lastQueueVersion) : '');

        fetch(pollUrl)
            .then(res => res.json())
            .then(data => {
                if (data && data.ok && data.data) {
                    if (data.data.version) {
                        const hadVersion = (lastQueueVersion !== '');
                        lastQueueVersion = data.data.version;
                        if (data.data.changed === false) return;
                        if (hadVersion) {
                            const orders = data.data.orders || [];
                            if (orders.length > lastOrderCount) playCashierChime();
                            location.reload();
                            return;
                        }
                    }

                    const stats = data.data.stats;
                    if (stats) {
                        const actEl = document.getElementById('statActive');
                        const signEl = document.getElementById('statSign');
                        const pendEl = document.getElementById('statPendingCash');
                        const compEl = document.getElementById('statCompleted');
                        if (actEl) actEl.textContent = stats.active_orders;
                        if (signEl) signEl.textContent = stats.sign_orders;
                        if (pendEl) pendEl.textContent = stats.pending_cash_orders;
                        if (compEl) compEl.textContent = stats.completed_today;
                    }

                    const orders = data.data.orders || [];
                    if (orders.length > lastOrderCount) {
                        playCashierChime();
                        location.reload();
                    }
                    lastOrderCount = orders.length;
                }
            })
            .catch(() => {});
    }

    function formatHumanElapsed(sec) {
        if (sec >= 43200) return { label: 'Stale', cls: 'timer-stale' };
        const mins = Math.max(0, Math.floor(sec / 60));
        let label = mins < 1 ? 'Just now' : (mins < 60 ? mins + ' min' : Math.floor(mins / 60) + 'h ' + (mins % 60) + 'm');
        let cls = mins >= 20 ? 'timer-red' : (mins >= 10 ? 'timer-amber' : 'timer-neutral');
        return { label, cls };
    }

    function updateCashierTimers() {
        const now = Date.now();
        document.querySelectorAll('.timer-pill[data-created-at]').forEach((el) => {
            const createdMs = Date.parse(el.dataset.createdAt || '');
            if (isNaN(createdMs)) return;
            const sec = Math.max(0, Math.floor((now - createdMs) / 1000));
            const res = formatHumanElapsed(sec);
            const span = el.querySelector('span');
            if (span) span.textContent = res.label;
            el.classList.remove('timer-neutral', 'timer-amber', 'timer-red', 'timer-stale');
            el.classList.add(res.cls);
        });
    }

    updateCashierTimers();
    setInterval(updateCashierTimers, 15000);
    setInterval(pollQueue, 3000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) pollQueue();
    });

    window.toggleCashierSound = function() {
        soundEnabled = !soundEnabled;
        const btn = document.getElementById('btnToggleSound');
        if (btn) {
            btn.querySelector('span').textContent = soundEnabled ? 'Sound On' : 'Muted';
        }
    };
})();
</script>
