<?php
/**
 * CafeSign - Customer Registration View (AUTH-04)
 */
?>
<div class="auth-wrapper" style="max-width: 480px; margin: 0 auto; padding: var(--space-md) var(--space-sm);">
    <div class="card" style="border-top: 4px solid var(--color-primary); box-shadow: var(--shadow-md);">
        <div class="card-body" style="padding: var(--space-lg);">
            <div style="text-align: center; margin-bottom: var(--space-md);">
                <span style="font-size: 2.2rem; display: inline-block; margin-bottom: 6px;">👤</span>
                <h1 style="font-size: 1.4rem; font-weight: 800; color: var(--color-text-main); margin-bottom: 4px;">
                    <?= e(__('register_title')) ?>
                </h1>
                <p style="font-size: 0.85rem; color: var(--color-text-muted); line-height: 1.4;">
                    <?= e(__('register_subtitle')) ?>
                </p>
            </div>

            <!-- Demo Balance Gift Notice -->
            <div style="background: linear-gradient(135deg, #ecfdf5, #d1fae5); border: 1.5px solid #a7f3d0; border-radius: var(--radius-md); padding: 10px 14px; margin-bottom: var(--space-md); text-align: center;">
                <span style="font-size: 1.1rem; vertical-align: middle;">🎁</span>
                <span style="font-weight: 800; color: #065f46; font-size: 0.9rem;">
                    <?= e(__('welcome_balance_note')) ?>
                </span>
            </div>

            <form action="<?= e(url('/register')) ?>" method="POST">
                <?= csrf_field() ?>

                <div class="form-group" style="margin-bottom: var(--space-sm);">
                    <label for="name" class="form-label" style="font-weight: 700;"><?= e(__('name_label')) ?></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        required
                        autofocus
                        placeholder="<?= e(__('name_placeholder')) ?>"
                        value="<?= e($_POST['name'] ?? '') ?>"
                    >
                </div>

                <div class="form-group" style="margin-bottom: var(--space-sm);">
                    <label for="email" class="form-label" style="font-weight: 700;"><?= e(__('email_label')) ?></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        required
                        autocomplete="email"
                        placeholder="customer@example.com"
                        value="<?= e($_POST['email'] ?? '') ?>"
                    >
                </div>

                <div class="form-group" style="margin-bottom: var(--space-sm);">
                    <label for="password" class="form-label" style="font-weight: 700;"><?= e(__('password_label')) ?></label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        required
                        minlength="6"
                        autocomplete="new-password"
                        placeholder="••••••••"
                    >
                    <small style="color: var(--color-text-muted); font-size: 0.78rem;"><?= e(__('password_min_hint')) ?></small>
                </div>

                <div class="form-group" style="margin-bottom: var(--space-md);">
                    <label for="password_confirmation" class="form-label" style="font-weight: 700;"><?= e(__('confirm_password')) ?></label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        class="form-control"
                        required
                        minlength="6"
                        autocomplete="new-password"
                        placeholder="••••••••"
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: var(--space-sm);">
                    <?= e(__('register_btn')) ?>
                </button>
            </form>

            <div style="text-align: center; margin-top: var(--space-md); padding-top: var(--space-sm); border-top: 1px solid var(--color-border-subtle); font-size: 0.88rem;">
                <a href="<?= e(url('/login')) ?>" style="color: var(--color-primary); font-weight: 700; text-decoration: underline;">
                    <?= e(__('already_have_account')) ?>
                </a>
            </div>
        </div>
    </div>
</div>
