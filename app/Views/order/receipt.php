<?php
/**
 * CafeSign - Digital Order Receipt & Live Stepper View (PAY-02, OPS-04, ACC-03)
 */

$status = $order['status'] ?? 'received';
$statusSteps = ['received', 'preparing', 'ready', 'completed'];
$currentStepIdx = array_search($status, $statusSteps, true);
if ($currentStepIdx === false) {
    $currentStepIdx = ($status === 'cancelled') ? -1 : 0;
}

$progressPct = match($status) {
    'received'  => 15,
    'preparing' => 50,
    'ready'     => 85,
    'completed' => 100,
    default     => 0,
};

$trackingUrl = url('/order/' . $order['order_number'] . ($guestToken ? '?token=' . urlencode($guestToken) : ''));
?>
<div style="max-width: 680px; margin: 0 auto; padding-bottom: var(--space-xl);">

    <!-- Ready Alert Banner (Dynamic via JS and Static if already ready) -->
    <div id="readyAlertBox" class="ready-pulse-box" style="display: <?= $status === 'ready' ? 'block' : 'none' ?>;">
        <div style="font-size: 2.2rem; margin-bottom: 4px;">🔔</div>
        <h2 style="font-size: 1.3rem; font-weight: 800; color: #065f46; margin-bottom: 6px;">
            <?= e(__('order_ready_alert', ['number' => $order['order_number']])) ?>
        </h2>
        <p style="font-size: 0.95rem; color: #047857; margin-bottom: 12px;">
            <?= e(__('ready_pickup_desc')) ?>
        </p>
        <div style="display: flex; justify-content: center; gap: 8px;">
            <button type="button" class="btn btn-sm btn-outline" id="btnToggleSound" onclick="toggleMute()" style="background: #ffffff; border-color: #10b981; color: #065f46;">
                🔊 <?= e(__('mute_sound')) ?>
            </button>
            <button type="button" class="btn btn-sm btn-primary" onclick="dismissAlert()">
                ✓ <?= e(__('dismiss_alert')) ?>
            </button>
        </div>
    </div>

    <!-- Live Stepper Card (OPS-04, ACC-03) -->
    <div class="card" style="margin-bottom: var(--space-md);">
        <div class="card-body" style="padding: var(--space-md) var(--space-sm);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-md); padding: 0 12px;">
                <div>
                    <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--color-text-main); margin: 0;">
                        ⏳ <?= e(__('order_stepper')) ?>
                    </h2>
                    <span id="liveBadge" class="badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 0.8rem; margin-top: 4px;">
                        ● <?= e(__('live_auto_update')) ?>
                    </span>
                </div>

                <div id="statusBadgeContainer">
                    <span id="statusBadge" class="badge" style="font-size: 0.95rem; padding: 6px 14px; background: <?= $status === 'ready' ? '#dcfce7; color: #15803d; border: 1px solid #bbf7d0;' : ($status === 'completed' ? '#f1f5f9; color: #475569;' : '#fef3c7; color: #b45309;') ?>">
                        <?= e(__('status_' . $status)) ?>
                    </span>
                </div>
            </div>

            <!-- Stepper Container -->
            <div class="order-stepper" id="orderStepper">
                <div class="stepper-progress-bar" id="stepperProgressBar" style="width: <?= $progressPct ?>%;"></div>

                <!-- Step 1: Received -->
                <div class="stepper-step <?= $currentStepIdx >= 0 ? ($currentStepIdx > 0 ? 'completed' : 'active') : '' ?>" data-step="received">
                    <div class="stepper-bubble">
                        <?= $currentStepIdx > 0 ? '✓' : '1' ?>
                    </div>
                    <div class="stepper-label"><?= e(__('status_received')) ?></div>
                </div>

                <!-- Step 2: Preparing -->
                <div class="stepper-step <?= $currentStepIdx >= 1 ? ($currentStepIdx > 1 ? 'completed' : 'active') : '' ?>" data-step="preparing">
                    <div class="stepper-bubble">
                        <?= $currentStepIdx > 1 ? '✓' : '2' ?>
                    </div>
                    <div class="stepper-label"><?= e(__('status_preparing')) ?></div>
                </div>

                <!-- Step 3: Ready -->
                <div class="stepper-step <?= $currentStepIdx >= 2 ? ($currentStepIdx > 2 ? 'completed' : 'active') : '' ?>" data-step="ready">
                    <div class="stepper-bubble">
                        <?= $currentStepIdx > 2 ? '✓' : '3' ?>
                    </div>
                    <div class="stepper-label"><?= e(__('status_ready')) ?></div>
                </div>

                <!-- Step 4: Completed -->
                <div class="stepper-step <?= $currentStepIdx >= 3 ? 'completed active' : '' ?>" data-step="completed">
                    <div class="stepper-bubble">
                        <?= $currentStepIdx >= 3 ? '✓' : '4' ?>
                    </div>
                    <div class="stepper-label"><?= e(__('status_completed')) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Printable Receipt Ticket Card (PAY-02) -->
    <div class="receipt-ticket">
        <div style="text-align: center; border-bottom: 2px dashed var(--color-border); padding-bottom: var(--space-md); margin-bottom: var(--space-md);">
            <div style="font-size: 0.85rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; margin-bottom: 4px;">
                ☕ <?= e(__('app_name')) ?>
            </div>
            <div style="font-size: 0.75rem; color: var(--color-text-subtle); margin-bottom: 10px;">
                <?= e(__('kfu_tagline')) ?>
            </div>

            <!-- Big Order Number Badge (ORD-03) -->
            <div style="margin: 8px 0;">
                <span style="display: block; font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 4px;"><?= e(__('order_number')) ?></span>
                <span class="ticket-number-badge">
                    #<?= e($order['order_number']) ?>
                </span>
            </div>
        </div>

        <!-- Ticket Meta Information -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.85rem; border-bottom: 1px solid var(--color-border-subtle); padding-bottom: var(--space-sm); margin-bottom: var(--space-sm);">
            <div>
                <span style="color: var(--color-text-muted);"><?= e(__('order_type_label')) ?>:</span>
                <strong><?= e(__('order_type_' . $order['order_type'])) ?></strong>
            </div>
            <div>
                <span style="color: var(--color-text-muted);"><?= e(__('order_source_label')) ?>:</span>
                <strong><?= e(__('order_source_' . $order['source'])) ?></strong>
            </div>
            <div>
                <span style="color: var(--color-text-muted);"><?= e(__('order_time')) ?>:</span>
                <span><?= e($order['created_at']) ?></span>
            </div>
            <div>
                <span style="color: var(--color-text-muted);"><?= e(__('payment_status_label')) ?>:</span>
                <strong style="color: <?= $order['paid_at'] ? 'var(--color-success)' : 'var(--color-danger)' ?>;">
                    <?= $order['paid_at'] ? e(__('payment_status_paid')) : e(__('payment_status_pending')) ?>
                </strong>
            </div>
        </div>

        <!-- Order Items Breakdown -->
        <table class="receipt-table">
            <thead>
                <tr>
                    <th><?= e(__('item_col')) ?></th>
                    <th style="text-align: center;"><?= e(__('qty_col')) ?></th>
                    <th style="text-align: end;"><?= e(__('total_col')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order['items'] as $item): ?>
                    <tr>
                        <td>
                            <strong style="color: var(--color-text-main); font-size: 1rem;"><?= e($item['name']) ?></strong>
                            <?php if (!empty($item['options'])): ?>
                                <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px;">
                                    <?php foreach ($item['options'] as $opt): ?>
                                        <span class="option-tag" style="font-size: 0.78rem;">• <?= e($opt['name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($item['notes'])): ?>
                                <div style="font-size: 0.8rem; color: var(--color-primary); font-style: italic; margin-top: 4px;">
                                    <?= e(__('note_prefix')) ?>: <?= e($item['notes']) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center; font-weight: 700;"><?= (int)$item['quantity'] ?></td>
                        <td style="text-align: end; font-weight: 700; color: var(--color-text-main);">
                            <?= e(format_price((float)$item['unit_price'] * (int)$item['quantity'])) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="border-top: 2px solid var(--color-border); font-size: 1.2rem; font-weight: 800;">
                    <td colspan="2" style="padding-top: 12px;"><?= e(__('cart_total')) ?></td>
                    <td style="text-align: end; padding-top: 12px; color: var(--color-primary);">
                        <?= e(format_price($order['total'])) ?>
                    </td>
                </tr>
                <?php if (!empty($order['payment']) && (float)($order['payment']['balance_after'] ?? 0) > 0): ?>
                    <tr style="font-size: 0.85rem; color: var(--color-text-muted);">
                        <td colspan="2" style="padding-top: 4px;"><?= e(__('balance_after_order')) ?></td>
                        <td style="text-align: end; padding-top: 4px; font-weight: 700; color: var(--color-success);">
                            <?= e(format_price($order['payment']['balance_after'])) ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tfoot>
        </table>

        <?php if (!empty($order['notes'])): ?>
            <div style="background: var(--color-surface-subtle); border-radius: var(--radius-sm); padding: var(--space-xs) var(--space-sm); font-size: 0.85rem; margin-top: var(--space-sm);">
                <strong><?= e(__('order_notes_label')) ?>:</strong>
                <span><?= e($order['notes']) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Tracking Link & QR Support -->
    <div class="card" style="margin-top: var(--space-md); background: #ffffff;">
        <div class="card-body">
            <h3 style="font-size: 0.95rem; font-weight: 700; margin-bottom: 6px; color: var(--color-text-main);">
                🔗 <?= e(__('track_order_title')) ?>
            </h3>
            <p style="font-size: 0.82rem; color: var(--color-text-muted); margin-bottom: 10px;">
                <?= e(__('track_link_hint')) ?>
            </p>
            <div style="display: flex; gap: 8px;">
                <input
                    type="text"
                    id="trackUrlInput"
                    class="form-control"
                    readonly
                    value="<?= e($trackingUrl) ?>"
                    style="font-size: 0.82rem; background: var(--color-surface-subtle);"
                >
                <button type="button" class="btn btn-outline btn-sm" onclick="copyTrackUrl()" style="white-space: nowrap;">
                    📋 <?= e(__('copy_link')) ?>
                </button>
            </div>
            <?php if (!empty($guestToken)): ?>
                <div style="margin-top: 8px; font-size: 0.8rem; color: var(--color-text-subtle);">
                    <?= e(__('security_token_label')) ?> <code style="font-weight: 700; color: var(--color-primary);"><?= e($guestToken) ?></code>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Action Buttons -->
    <div style="display: flex; gap: var(--space-sm); margin-top: var(--space-md);">
        <button type="button" class="btn btn-outline btn-lg" onclick="window.print()" style="flex: 1;">
            🖨️ <?= e(__('print_receipt')) ?>
        </button>
        <a href="<?= e(url('/menu')) ?>" class="btn btn-primary btn-lg" style="flex: 1;">
            ☕ <?= e(__('order_again')) ?>
        </a>
    </div>
</div>

<script>
(function() {
    const orderNumber = <?= json_encode($order['order_number']) ?>;
    const guestToken  = <?= json_encode($guestToken ?? '') ?>;
    let currentStatus = <?= json_encode($status) ?>;
    let isSoundMuted  = false;
    let hasAlertedReady = (currentStatus === 'ready');

    const steps = ['received', 'preparing', 'ready', 'completed'];
    const percentages = {
        'received': 15,
        'preparing': 50,
        'ready': 85,
        'completed': 100
    };

    // Web Audio Synthesizer for pleasant accessible ready chime (ACC-03)
    function playReadyChime() {
        if (isSoundMuted) return;
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            const ctx = new AudioContext();

            // Note 1: C5 (523.25 Hz)
            const osc1 = ctx.createOscillator();
            const gain1 = ctx.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(523.25, ctx.currentTime);
            gain1.gain.setValueAtTime(0.3, ctx.currentTime);
            gain1.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
            osc1.connect(gain1);
            gain1.connect(ctx.destination);
            osc1.start(ctx.currentTime);
            osc1.stop(ctx.currentTime + 0.35);

            // Note 2: E5 (659.25 Hz) after 150ms
            const osc2 = ctx.createOscillator();
            const gain2 = ctx.createGain();
            osc2.type = 'sine';
            osc2.frequency.setValueAtTime(659.25, ctx.currentTime + 0.15);
            gain2.gain.setValueAtTime(0.35, ctx.currentTime + 0.15);
            gain2.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.65);
            osc2.connect(gain2);
            gain2.connect(ctx.destination);
            osc2.start(ctx.currentTime + 0.15);
            osc2.stop(ctx.currentTime + 0.65);
        } catch (e) {
            console.warn('AudioContext not allowed or not supported:', e);
        }
    }

    // Vibration trigger (ACC-03)
    function triggerVibration() {
        if ('vibrate' in navigator) {
            try {
                navigator.vibrate([250, 100, 250, 100, 400]);
            } catch (e) {}
        }
    }

    // Update DOM stepper
    function updateStepperUI(newStatus) {
        currentStatus = newStatus;
        const currentIdx = steps.indexOf(newStatus);
        const progressBar = document.getElementById('stepperProgressBar');
        if (progressBar && percentages[newStatus]) {
            progressBar.style.width = percentages[newStatus] + '%';
        }

        const stepEls = document.querySelectorAll('.stepper-step');
        stepEls.forEach((el, idx) => {
            el.classList.remove('active', 'completed');
            const bubble = el.querySelector('.stepper-bubble');
            if (currentIdx > idx) {
                el.classList.add('completed');
                if (bubble) bubble.textContent = '✓';
            } else if (currentIdx === idx) {
                el.classList.add('active');
                if (bubble) bubble.textContent = (idx + 1).toString();
            } else {
                if (bubble) bubble.textContent = (idx + 1).toString();
            }
        });

        // Update badge
        const badge = document.getElementById('statusBadge');
        if (badge) {
            if (newStatus === 'ready') {
                badge.style.background = '#dcfce7';
                badge.style.color = '#15803d';
                badge.style.border = '1px solid #bbf7d0';
                badge.textContent = '<?= e(__('status_ready')) ?>';
            } else if (newStatus === 'completed') {
                badge.style.background = '#f1f5f9';
                badge.style.color = '#475569';
                badge.textContent = '<?= e(__('status_completed')) ?>';
            } else if (newStatus === 'preparing') {
                badge.style.background = '#fef3c7';
                badge.style.color = '#b45309';
                badge.textContent = '<?= e(__('status_preparing')) ?>';
            }
        }

        // Ready actions
        if (newStatus === 'ready' && !hasAlertedReady) {
            hasAlertedReady = true;
            const readyBox = document.getElementById('readyAlertBox');
            if (readyBox) readyBox.style.display = 'block';
            playReadyChime();
            triggerVibration();
        }
    }

    // Polling function (OPS-04, ACC-03)
    let pollTimer = null;
    function pollOrderStatus() {
        if (currentStatus === 'completed' || currentStatus === 'cancelled') {
            if (pollTimer) clearInterval(pollTimer);
            return;
        }

        const url = '<?= url('/api/order/status/') ?>' + encodeURIComponent(orderNumber) +
                    (guestToken ? '?token=' + encodeURIComponent(guestToken) : '');

        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(data => {
                if (data && data.ok && data.data && data.data.status) {
                    if (data.data.status !== currentStatus) {
                        updateStepperUI(data.data.status);
                    }
                }
            })
            .catch(err => {
                // Silently tolerate transient network glitches
            });
    }

    // Start 3-second polling
    if (currentStatus !== 'completed' && currentStatus !== 'cancelled') {
        pollTimer = setInterval(pollOrderStatus, 3000);
    }

    // Window helpers
    window.toggleMute = function() {
        isSoundMuted = !isSoundMuted;
        const btn = document.getElementById('btnToggleSound');
        if (btn) {
            btn.innerHTML = isSoundMuted ? '🔇 <?= e(__('unmute_sound')) ?>' : '🔊 <?= e(__('mute_sound')) ?>';
        }
    };

    window.dismissAlert = function() {
        const box = document.getElementById('readyAlertBox');
        if (box) box.style.display = 'none';
    };

    window.copyTrackUrl = function() {
        const input = document.getElementById('trackUrlInput');
        if (input) {
            input.select();
            input.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(input.value).then(() => {
                alert(<?= json_encode('✓ ' . __('copy_success_alert')) ?>);
            }).catch(() => {
                document.execCommand('copy');
                alert(<?= json_encode('✓ ' . __('copy_success_alert')) ?>);
            });
        }
    };
})();
</script>
