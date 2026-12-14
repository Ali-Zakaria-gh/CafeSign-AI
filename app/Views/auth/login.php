<?php
/**
 * CafeSign - Staff & Admin Login View (AUTH-01, AUTH-02)
 */
?>
<div class="auth-wrapper">
    <div class="card" style="border-top: 4px solid var(--color-primary);">
        <div class="card-body" style="padding: var(--space-lg);">
            <div style="text-align: center; margin-bottom: var(--space-md);">
                <span style="font-size: 2.2rem; display: inline-block; margin-bottom: 6px;">🔐</span>
                <h1 style="font-size: 1.4rem; font-weight: 800; color: var(--color-text-main);">
                    <?= e(__('login_title')) ?>
                </h1>
                <p style="font-size: 0.85rem; color: var(--color-text-muted);">
                    <?= e(__('login_subtitle')) ?>
                </p>
                <?php if (!empty($requestedRole) && in_array($requestedRole, ['cashier', 'kitchen', 'admin', 'customer'], true)): ?>
                    <div style="margin-top: 8px;">
                        <span class="badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-weight: 700;">
                            <?= e(__('role_' . $requestedRole)) ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <form action="<?= e(url('/login')) ?>" method="POST" novalidate>
                <!-- CSRF Protection (Core Security) -->
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="email" class="form-label"><?= e(__('email_label')) ?></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="staff@cafesign.local"
                        value="<?= e($_POST['email'] ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label"><?= e(__('password_label')) ?></label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: var(--space-md);">
                    <?= e(__('login_button')) ?>
                </button>
            </form>

            <!-- Customer Registration Link (AUTH-04) -->
            <div style="text-align: center; margin-top: var(--space-md); padding-top: var(--space-sm); border-top: 1px dashed var(--color-border); font-size: 0.9rem;">
                <span style="color: var(--color-text-muted);"><?= e(__('new_customer_q')) ?></span>
                <a href="<?= e(url('/register')) ?>" style="color: var(--color-primary); font-weight: 800; text-decoration: underline; margin-inline-start: 4px;">
                    <?= e(__('customer_register')) ?> 🎁
                </a>
            </div>

            <!-- Quick Demo Accounts Box -->
            <div style="margin-top: var(--space-md); background: var(--color-surface-subtle); border: 1px solid var(--color-border); border-radius: var(--radius-md); padding: var(--space-sm); font-size: 0.8rem; color: var(--color-text-muted);">
                <p style="font-weight: 800; margin-bottom: 6px; color: var(--color-text-main);">
                    ℹ️ Demo Accounts (Click Fill to auto-fill):
                </p>
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <?php
                    $demoCreds = [
                        ['role' => 'Admin',    'email' => 'admin@cafesign.local',    'pass' => 'admin123'],
                        ['role' => 'Cashier',  'email' => 'cashier@cafesign.local',  'pass' => 'cashier123'],
                        ['role' => 'Kitchen',  'email' => 'kitchen@cafesign.local',  'pass' => 'kitchen123'],
                        ['role' => 'Customer', 'email' => 'customer@cafesign.local', 'pass' => 'customer123'],
                    ];
                    foreach ($demoCreds as $dc):
                    ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 6px; font-family: monospace; font-size: 0.76rem; background: #fff; padding: 4px 8px; border-radius: 6px; border: 1px solid var(--color-border-subtle);">
                            <span><strong><?= e($dc['role']) ?>:</strong> <?= e($dc['email']) ?> | <?= e($dc['pass']) ?></span>
                            <button type="button" class="btn btn-sm btn-outline" style="padding: 2px 8px; font-size: 0.72rem;" onclick="fillDemoLogin('<?= e($dc['email']) ?>', '<?= e($dc['pass']) ?>')">Fill</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function fillDemoLogin(email, pass) {
    const eEl = document.getElementById('email');
    const pEl = document.getElementById('password');
    if (eEl) eEl.value = email;
    if (pEl) pEl.value = pass;
}
</script>
