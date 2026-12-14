<?php
/**
 * buna bet (CafeSign) - Home View
 */
?>
<div class="container-wide" style="padding-top: var(--space-sm); padding-bottom: var(--space-xl);">
    <!-- 1. Hero Banner: Terracotta-to-Espresso Gradient + Swirl Motif + Logo + Dual CTAs -->
    <section class="buna-hero-banner" style="padding: 44px 24px;">
        <div class="buna-hero-content" style="max-width: 640px; margin-inline: auto;">
            <img src="<?= e(url('public/images/bunabet-logo-cream.png')) ?>" alt="buna bet" class="buna-hero-logo">
            <p class="font-display" style="font-size: clamp(1.45rem, 3vw, 2.1rem); font-weight: 700; color: #fffaf3; margin: 4px 0 8px 0; line-height: 1.25;">
                Specialty Coffee &amp; Warm Cinnabon
            </p>
            <p style="font-size: 0.98rem; color: rgba(251, 246, 239, 0.9); margin: 0 auto 22px auto; line-height: 1.6; max-width: 500px;">
                Order effortlessly by touch or American Sign Language — freshly brewed specialty origins and warm cinnamon rolls.
            </p>
            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 12px;">
                <a href="<?= e(url('/menu')) ?>" class="btn btn-lg" style="background: #fbf6ef; color: #2a1608; font-weight: 800; padding-inline: 26px; border-radius: 999px;">
                    <?= icon('coffee', 18) ?> <span>Order Now</span>
                </a>
                <a href="<?= e(url('/sign')) ?>" class="btn btn-lg" style="background: rgba(42, 22, 8, 0.45); color: #fff1c2; border: 1.5px solid rgba(255, 241, 194, 0.45); font-weight: 800; padding-inline: 24px; border-radius: 999px;">
                    <?= icon('hand', 18) ?> <span>Order with Sign</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Two Ways to Order -->
    <section style="margin-bottom: var(--space-xl);">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: var(--space-md);">
            <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border);">
                <div class="card-body" style="padding: var(--space-lg); display: flex; flex-direction: column; gap: 12px; height: 100%;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div class="empty-state-icon" style="margin: 0; width: 48px; height: 48px;">
                            <?= icon('smartphone', 22) ?>
                        </div>
                        <div>
                            <span class="badge" style="background: var(--color-surface-subtle); color: var(--color-secondary); font-weight: 700;">Touch Menu</span>
                            <h2 class="font-display" style="font-size: 1.2rem; font-weight: 700; color: var(--color-secondary); margin: 2px 0 0 0;">
                                Order by Touch
                            </h2>
                        </div>
                    </div>
                    <p style="font-size: 0.9rem; color: var(--color-text-muted); line-height: 1.55; margin: 0;">
                        Browse specialty pours, espresso drinks, and warm Cinnabon rolls with instant customization.
                    </p>
                    <a href="<?= e(url('/menu')) ?>" class="btn btn-outline btn-block" style="margin-top: auto;">
                        <span>Explore Menu</span> <?= icon('arrow-right', 16) ?>
                    </a>
                </div>
            </div>

            <div class="card" style="background: linear-gradient(135deg, #ffffff 0%, #fffaf0 100%); border: 1.5px solid #e7cbb2;">
                <div class="card-body" style="padding: var(--space-lg); display: flex; flex-direction: column; gap: 12px; height: 100%;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div class="empty-state-icon" style="margin: 0; width: 48px; height: 48px; background: var(--color-honey); color: var(--color-primary-dark);">
                            <?= icon('hand', 22) ?>
                        </div>
                        <div>
                            <span class="badge" style="background: var(--color-honey); color: var(--color-secondary); font-weight: 800;">Live &middot; In-Browser AI</span>
                            <h2 class="font-display" style="font-size: 1.2rem; font-weight: 700; color: var(--color-secondary); margin: 2px 0 0 0;">
                                Order with Sign Language
                            </h2>
                        </div>
                    </div>
                    <p style="font-size: 0.9rem; color: var(--color-text-muted); line-height: 1.55; margin: 0;">
                        Use ASL signs &amp; letter codes right in your browser. Camera stays private on your device.
                    </p>
                    <a href="<?= e(url('/sign')) ?>" class="btn btn-primary btn-block" style="margin-top: auto;">
                        <span>Start Sign Order</span> <?= icon('arrow-right', 16) ?>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Featured Best Sellers (using Menu Photos) -->
    <section style="margin-bottom: var(--space-xl);">
        <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: var(--space-md);">
            <h2 class="font-display" style="font-size: 1.45rem; font-weight: 700; color: var(--color-secondary); margin: 0;">
                Guest Favorites
            </h2>
            <a href="<?= e(url('/menu')) ?>" style="font-size: 0.88rem; font-weight: 700; color: var(--color-primary); display: inline-flex; align-items: center; gap: 4px;">
                <span>Full Menu</span> <?= icon('arrow-right', 15) ?>
            </a>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px;">
            <?php
            $featured = [
                ['title' => 'Cinnabon Classic', 'price' => 16.00, 'img' => 'public/images/menu/cinnabon-classic.jpg', 'tag' => 'Best Seller'],
                ['title' => 'Iced Latte',       'price' => 15.00, 'img' => 'public/images/menu/iced-latte.jpg',       'tag' => 'Best Seller'],
                ['title' => 'Alfredo',          'price' => 14.00, 'img' => 'public/images/menu/alfredo.jpg',          'tag' => 'Barista Pick'],
                ['title' => 'V60 Pour-over',    'price' => 14.00, 'img' => 'public/images/menu/v60.jpg',              'tag' => 'Specialty'],
            ];
            foreach ($featured as $f):
            ?>
                <a href="<?= e(url('/menu')) ?>" style="text-decoration: none; color: inherit; display: flex; flex-direction: column; text-align: center;">
                    <div style="position: relative; aspect-ratio: 1 / 1; border-radius: 18px; overflow: hidden; background: #e4d2bc; box-shadow: var(--shadow-md); margin-bottom: 10px;">
                        <img src="<?= e(url($f['img'])) ?>" alt="<?= e($f['title']) ?>" loading="lazy" style="width: 100%; height: 100%; object-fit: cover;">
                        <span style="position: absolute; top: 8px; right: 8px; background: #2a1608; color: #fbf6ef; font-size: 0.7rem; font-weight: 700; padding: 4px 10px; border-radius: 999px;">
                            <?= e($f['tag']) ?>
                        </span>
                    </div>
                    <div class="font-display" style="font-weight: 700; font-size: 0.98rem; color: var(--color-secondary);"><?= e($f['title']) ?></div>
                    <div class="tabular-nums" style="font-weight: 800; font-size: 0.9rem; color: var(--color-primary);"><?= e(format_price($f['price'])) ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 4. Choose Your Role (Demo / Evaluation Quick Access) -->
    <section style="margin-top: var(--space-lg);">
        <div style="text-align: center; margin-bottom: var(--space-md);">
            <h2 class="font-display" style="font-size: 1.35rem; font-weight: 700; color: var(--color-secondary); margin-bottom: 4px;">
                Explore Cafe Roles
            </h2>
            <p style="font-size: 0.88rem; color: var(--color-text-muted); margin: 0;">
                Jump directly into any terminal to preview the end-to-end cafe workflow.
            </p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: var(--space-sm);">
            <?php
            $roles = [
                ['key' => 'customer', 'icon' => 'shopping-bag',     'title' => __('role_customer'), 'desc' => __('role_customer_desc'), 'cta' => __('role_enter_customer'), 'url' => '/menu',          'primary' => true],
                ['key' => 'cashier',  'icon' => 'banknote',         'title' => __('role_cashier'),  'desc' => __('role_cashier_desc'),  'cta' => __('role_enter_cashier'),  'url' => '/staff/cashier', 'primary' => false],
                ['key' => 'kitchen',  'icon' => 'flame',            'title' => __('role_kitchen'),  'desc' => __('role_kitchen_desc'),  'cta' => __('role_enter_kitchen'),  'url' => '/staff/kitchen', 'primary' => false],
                ['key' => 'admin',    'icon' => 'layout-dashboard', 'title' => __('role_admin'),    'desc' => __('role_admin_desc'),    'cta' => __('role_enter_admin'),    'url' => '/admin',         'primary' => false],
            ];
            foreach ($roles as $r):
            ?>
                <div class="card" style="background: #ffffff; border: 1.5px solid var(--color-border);">
                    <div class="card-body" style="padding: var(--space-md); display: flex; flex-direction: column; justify-content: space-between; gap: 12px; height: 100%;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; font-weight: 800; font-size: 1rem; color: var(--color-secondary); margin-bottom: 4px;">
                                <span style="color: var(--color-primary);"><?= icon($r['icon'], 18) ?></span>
                                <span><?= e($r['title']) ?></span>
                            </div>
                            <p style="font-size: 0.84rem; color: var(--color-text-muted); margin: 0; line-height: 1.5;">
                                <?= e($r['desc']) ?>
                            </p>
                        </div>
                        <?php if (is_demo_mode()): ?>
                            <form method="POST" action="<?= e(url('/demo/login')) ?>" style="margin: 0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="role" value="<?= e($r['key']) ?>">
                                <button type="submit" class="btn <?= $r['primary'] ? 'btn-primary' : 'btn-outline' ?> btn-sm btn-block">
                                    <span><?= e($r['cta']) ?></span> <?= icon('arrow-right', 15) ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <a href="<?= e(url($r['key'] === 'customer' ? '/menu' : '/login?role=' . $r['key'])) ?>" class="btn <?= $r['primary'] ? 'btn-primary' : 'btn-outline' ?> btn-sm btn-block">
                                <span><?= e($r['cta']) ?></span> <?= icon('arrow-right', 15) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
