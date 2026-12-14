<?php
/**
 * buna bet (CafeSign) - Dark Espresso Kitchen Display System (KDS)
 * 3 columns (New, Preparing, Ready), oldest first within each column,
 * distance-readable typography, urgency color-coded timers, single ASL badge, visual flash.
 */

$cols = [
    'received'  => ['title' => 'New',       'accent' => '#d97706', 'items' => []],
    'preparing' => ['title' => 'Preparing', 'accent' => '#3b82f6', 'items' => []],
    'ready'     => ['title' => 'Ready',     'accent' => '#2f6f4e', 'items' => []],
];

// Sort oldest first so baristas work FIFO
$sortedOrders = $orders;
usort($sortedOrders, fn($a, $b) => (int)$a['id'] <=> (int)$b['id']);

foreach ($sortedOrders as $ord) {
    $st = $ord['status'] ?? 'received';
    if (isset($cols[$st])) {
        $cols[$st]['items'][] = $ord;
    }
}
?>
<style>
    .kds-shell {
        background: #221208;
        color: #fbf6ef;
        border-radius: 24px;
        padding: 20px;
        box-shadow: var(--shadow-lg);
    }
    .kds-columns {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        align-items: start;
    }
    @media (max-width: 960px) {
        .kds-columns {
            grid-template-columns: 1fr;
        }
    }
    .kds-col {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(241, 228, 211, 0.14);
        border-radius: 18px;
        padding: 14px;
    }
    .kds-col-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 10px;
        margin-bottom: 12px;
        border-bottom: 2px solid rgba(241, 228, 211, 0.16);
    }
    .kds-ticket {
        background: #fbf6ef;
        color: #2a1608;
        border-radius: 16px;
        padding: 16px;
        margin-bottom: 12px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
    }
    .kds-ticket:last-child {
        margin-bottom: 0;
    }
    @keyframes kdsFlash {
        0%, 100% { box-shadow: 0 0 0 0 rgba(217, 119, 6, 0); }
        50% { box-shadow: 0 0 0 6px rgba(217, 119, 6, 0.75); }
    }
    .kds-shell.flash-new {
        animation: kdsFlash 0.6s ease 2;
    }
</style>

<div id="kdsShell" class="kds-shell">
    <!-- KDS Top Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
        <div>
            <h1 class="font-display" style="font-size: 1.75rem; font-weight: 700; color: #fbf6ef; margin: 0 0 4px 0;">
                Barista &amp; Kitchen Display
            </h1>
            <p style="font-size: 0.92rem; color: #f1e4d3; margin: 0;">
                Active Orders: <strong id="kdsActiveCount" class="tabular-nums" style="color: #fff1c2; font-size: 1.05rem;"><?= count($orders) ?></strong>
                &middot; Sorted oldest first
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 10px;">
            <button type="button" id="btnToggleKitchenSound" class="btn btn-sm" onclick="toggleKitchenSound()" style="background: rgba(255,255,255,0.12); color: #fbf6ef; border: 1px solid rgba(241,228,211,0.28);">
                <?= icon('volume-2', 16) ?> <span>Sound On</span>
            </button>
            <span class="badge" style="background: #2f6f4e; color: #ffffff; padding: 8px 14px; font-weight: 800;">
                <?= icon('refresh', 14) ?> <span>Live Connected</span>
            </span>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div style="text-align: center; padding: 54px 20px; background: rgba(255,255,255,0.04); border-radius: 18px; border: 1px dashed rgba(241,228,211,0.2);">
            <div style="color: #fff1c2; margin-bottom: 10px;"><?= icon('check-circle', 40) ?></div>
            <h2 class="font-display" style="font-size: 1.4rem; color: #fbf6ef; margin: 0 0 6px 0;">All caught up!</h2>
            <p style="font-size: 0.95rem; color: #f1e4d3; margin: 0;">New orders will trigger a chime and visual flash.</p>
        </div>
    <?php else: ?>
        <div class="kds-columns" id="kitchenBoard">
            <?php foreach ($cols as $colKey => $col): ?>
                <section class="kds-col" aria-label="<?= e($col['title']) ?>">
                    <div class="kds-col-head">
                        <h2 class="font-display" style="font-size: 1.2rem; font-weight: 700; color: #fbf6ef; margin: 0; display: flex; align-items: center; gap: 8px;">
                            <span style="width: 10px; height: 10px; border-radius: 999px; background: <?= e($col['accent']) ?>; display: inline-block;"></span>
                            <span><?= e($col['title']) ?></span>
                        </h2>
                        <span class="badge tabular-nums" style="background: rgba(255,255,255,0.14); color: #fff1c2; font-weight: 800;">
                            <?= count($col['items']) ?>
                        </span>
                    </div>

                    <?php if (empty($col['items'])): ?>
                        <p style="font-size: 0.85rem; color: rgba(241,228,211,0.6); text-align: center; padding: 24px 0; margin: 0;">
                            No orders
                        </p>
                    <?php else: ?>
                        <?php foreach ($col['items'] as $ord): ?>
                            <?php
                            $elapsed = format_elapsed((int)($ord['elapsed_seconds'] ?? 0), false);
                            $humanOrderNote = humanize_asl_note($ord['notes'] ?? '');
                            ?>
                            <article class="kds-ticket" style="border-top: 5px solid <?= e($col['accent']) ?>;" id="kds-card-<?= e($ord['order_number']) ?>">
                                <!-- Header -->
                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px;">
                                    <span class="tabular-nums" style="font-size: 1.35rem; font-weight: 800; color: #2a1608; white-space: nowrap;">
                                        <?= e(short_order_number((string)$ord['order_number'])) ?>
                                    </span>
                                    <span class="timer-pill timer-<?= e($elapsed['urgency']) ?>" data-created-at="<?= e($ord['created_at_iso'] ?? '') ?>">
                                        <?= icon('clock', 13) ?> <span><?= e($elapsed['label']) ?></span>
                                    </span>
                                </div>

                                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px dashed #d6c5b3;">
                                    <span style="font-size: 0.85rem; font-weight: 700; color: #695446;">
                                        <?= e(__('order_type_' . $ord['order_type'])) ?> &middot; <?= e($ord['customer_name'] ?? 'Guest') ?>
                                    </span>
                                    <?php if ($ord['source'] === 'sign'): ?>
                                        <span class="badge" style="background: #fff1c2; color: #2a1608; border: 1px solid #e2c777; font-weight: 800;">
                                            <?= icon('hand', 13) ?> <span>Signed</span>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <!-- Items Checklist -->
                                <ul style="list-style: none; padding: 0; margin: 0 0 12px 0; display: flex; flex-direction: column; gap: 8px;">
                                    <?php foreach ($ord['items'] as $item): ?>
                                        <?php $itemNote = humanize_asl_note($item['notes'] ?? ''); ?>
                                        <li style="background: #ffffff; border: 1px solid #e5d5c3; border-radius: 10px; padding: 10px 12px;">
                                            <div style="font-size: 1.08rem; font-weight: 800; color: #2a1608;">
                                                <span class="tabular-nums" style="color: #b5532b; margin-inline-end: 6px;"><?= (int)$item['quantity'] ?>&times;</span>
                                                <?= e($item['name']) ?>
                                            </div>
                                            <?php if (!empty($item['options'])): ?>
                                                <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px;">
                                                    <?php foreach ($item['options'] as $opt): ?>
                                                        <span class="option-tag" style="font-size: 0.8rem; font-weight: 700;">
                                                            <?= e($opt['name']) ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($itemNote !== ''): ?>
                                                <div style="margin-top: 4px; font-size: 0.82rem; color: #7a3316; font-weight: 700;">
                                                    <?= e($itemNote) ?>
                                                </div>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <?php if ($humanOrderNote !== ''): ?>
                                    <div style="background: #fff8eb; border: 1px solid #f7deb3; border-radius: 10px; padding: 8px 10px; font-size: 0.85rem; color: #7a3316; margin-bottom: 12px;">
                                        <strong>Note:</strong> <?= e($humanOrderNote) ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Touch Action (Min 52px) -->
                                <?php if ($ord['status'] === 'received'): ?>
                                    <form action="<?= e(url('/staff/order/status')) ?>" method="POST" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="order_number" value="<?= e($ord['order_number']) ?>">
                                        <input type="hidden" name="status" value="preparing">
                                        <button type="submit" class="btn btn-primary btn-block" style="min-height: 52px; font-size: 1rem; font-weight: 800;">
                                            <?= icon('flame', 18) ?> <span>Start Preparing</span>
                                        </button>
                                    </form>
                                <?php elseif ($ord['status'] === 'preparing'): ?>
                                    <form action="<?= e(url('/staff/order/status')) ?>" method="POST" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="order_number" value="<?= e($ord['order_number']) ?>">
                                        <input type="hidden" name="status" value="ready">
                                        <button type="submit" class="btn btn-block" style="min-height: 52px; font-size: 1rem; font-weight: 800; background: #2f6f4e; color: #ffffff; border: none;">
                                            <?= icon('bell', 18) ?> <span>Mark Ready</span>
                                        </button>
                                    </form>
                                <?php elseif ($ord['status'] === 'ready'): ?>
                                    <div class="status-pill status-ready" style="width: 100%; min-height: 44px; justify-content: center; font-weight: 800;">
                                        <?= icon('bell', 15) ?> <span>Ready &middot; waiting for handover</span>
                                    </div>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
(function() {
    let soundEnabled = true;
    let lastKitchenCount = <?= count($orders) ?>;
    let lastKitchenVersion = '';

    function playKitchenChime() {
        const shell = document.getElementById('kdsShell');
        if (shell) {
            shell.classList.remove('flash-new');
            void shell.offsetWidth;
            shell.classList.add('flash-new');
        }
        if (!soundEnabled) return;
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime);
            osc.frequency.setValueAtTime(880, ctx.currentTime + 0.15);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.5);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(ctx.currentTime);
            osc.stop(ctx.currentTime + 0.5);
        } catch (e) {}
    }

    function pollKitchenQueue() {
        if (document.hidden) return;
        const url = '<?= url('/api/staff/orders/poll?filter=active') ?>' +
            (lastKitchenVersion ? '&v=' + encodeURIComponent(lastKitchenVersion) : '');

        fetch(url)
            .then(res => res.json())
            .then(data => {
                if (data && data.ok && data.data) {
                    if (data.data.version) {
                        const hadVersion = (lastKitchenVersion !== '');
                        lastKitchenVersion = data.data.version;
                        if (data.data.changed === false) return;
                        if (hadVersion) {
                            const orders = data.data.orders || [];
                            if (orders.length > lastKitchenCount) playKitchenChime();
                            location.reload();
                            return;
                        }
                    }

                    const orders = data.data.orders || [];
                    const countEl = document.getElementById('kdsActiveCount');
                    if (countEl) countEl.textContent = orders.length;

                    if (orders.length > lastKitchenCount) {
                        playKitchenChime();
                        location.reload();
                    } else if (orders.length !== lastKitchenCount) {
                        location.reload();
                    }
                    lastKitchenCount = orders.length;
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

    function updateKitchenTimers() {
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

    updateKitchenTimers();
    setInterval(updateKitchenTimers, 15000);
    setInterval(pollKitchenQueue, 3000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) pollKitchenQueue();
    });

    window.toggleKitchenSound = function() {
        soundEnabled = !soundEnabled;
        const btn = document.getElementById('btnToggleKitchenSound');
        if (btn) {
            btn.querySelector('span').textContent = soundEnabled ? 'Sound On' : 'Muted';
        }
    };
})();
</script>
