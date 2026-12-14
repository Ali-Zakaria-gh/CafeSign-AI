<?php
/**
 * buna bet (CafeSign) - Collapsible Demo Role Switcher Pill
 * Shown across layouts ONLY when DEMO_MODE = true.
 */
if (!is_demo_mode()) {
    return;
}

$activeRole = \App\Core\Auth::check() ? (string)\App\Core\Auth::role() : 'guest';
$roleLabels = [
    'guest'    => 'Guest',
    'customer' => 'Customer',
    'cashier'  => 'Cashier',
    'kitchen'  => 'Kitchen',
    'admin'    => 'Admin',
];
$currentLabel = $roleLabels[$activeRole] ?? ucfirst($activeRole);
?>
<style>
.demo-switcher-wrap {
    position: fixed;
    bottom: 12px;
    inset-inline-end: 12px;
    z-index: 9000;
    max-width: calc(100vw - 24px);
}
@media (max-width: 767px) {
    .demo-switcher-wrap {
        bottom: 72px;
    }
}
.demo-switcher-bar {
    background: rgba(42, 22, 8, 0.95);
    color: #fbf6ef;
    border: 1.5px solid #b5532b;
    border-radius: 999px;
    padding: 5px 10px;
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 0.76rem;
    box-shadow: 0 8px 24px rgba(42, 22, 8, 0.28);
}
.demo-toggle-pill {
    background: none;
    border: none;
    color: #f1e4d3;
    font-weight: 800;
    font-size: 0.76rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 4px;
    white-space: nowrap;
}
.demo-actions-tray {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 5px;
}
.demo-switcher-bar.collapsed .demo-actions-tray {
    display: none;
}
.demo-switcher-btn {
    background: rgba(255, 255, 255, 0.12);
    color: #f1e4d3;
    border: 1px solid rgba(241, 228, 211, 0.25);
    border-radius: 999px;
    padding: 4px 10px;
    font-size: 0.74rem;
    font-weight: 700;
    cursor: pointer;
    line-height: 1.3;
}
.demo-switcher-btn:hover {
    background: rgba(181, 83, 43, 0.5);
    color: #ffffff;
}
.demo-switcher-btn.active {
    background: #b5532b;
    color: #ffffff;
    border-color: #f1e4d3;
}
.demo-exit-btn {
    background: rgba(180, 59, 50, 0.28);
    color: #fecaca;
    border: 1px solid rgba(248, 113, 113, 0.45);
    border-radius: 999px;
    padding: 4px 10px;
    font-size: 0.74rem;
    font-weight: 700;
    cursor: pointer;
    line-height: 1.3;
}
.demo-exit-btn:hover {
    background: #b43b32;
    color: #ffffff;
}
</style>
<div class="demo-switcher-wrap" role="region" aria-label="Demo Role Switcher">
    <div id="demoSwitcherBar" class="demo-switcher-bar collapsed">
        <button type="button" id="demoToggleBtn" class="demo-toggle-pill" aria-expanded="false" title="Switch demo role">
            <span>Viewing as: <strong style="color:#fff1c2;"><?= e($currentLabel) ?></strong></span>
            <?= icon('chevron-down', 14) ?>
        </button>
        <div class="demo-actions-tray">
            <?php foreach (['customer' => 'Customer', 'cashier' => 'Cashier', 'kitchen' => 'Kitchen', 'admin' => 'Admin'] as $rKey => $rTitle): ?>
                <form method="POST" action="<?= e(url('/demo/login')) ?>" style="display: inline; margin: 0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="role" value="<?= e($rKey) ?>">
                    <button type="submit" class="demo-switcher-btn <?= $activeRole === $rKey ? 'active' : '' ?>">
                        <?= e($rTitle) ?>
                    </button>
                </form>
            <?php endforeach; ?>
            <?php if ($activeRole !== 'guest'): ?>
                <form method="POST" action="<?= e(url('/demo/exit')) ?>" style="display: inline; margin: 0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="demo-exit-btn">Exit demo</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const bar = document.getElementById('demoSwitcherBar');
    const btn = document.getElementById('demoToggleBtn');
    if (!bar || !btn) return;
    if (localStorage.getItem('buna_demo_open') === '1') {
        bar.classList.remove('collapsed');
        btn.setAttribute('aria-expanded', 'true');
    }
    btn.addEventListener('click', () => {
        const isCollapsed = bar.classList.toggle('collapsed');
        btn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
        localStorage.setItem('buna_demo_open', isCollapsed ? '0' : '1');
    });
});
</script>
