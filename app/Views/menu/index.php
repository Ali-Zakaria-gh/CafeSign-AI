<?php
/**
 * buna bet (CafeSign) - Menu Catalog View
 * Refinements: Fraunces headings, kcal chip separated from description,
 * unified format_price(), 44px+ Add buttons, sticky category bar, toast feedback.
 */

$bakeryItems = [];
$v60Items = [];
$espressoItems = [];
$drinkItems = [];

foreach ($items as $item) {
    $catName = strtolower(trim((string)($item['category_name_en'] ?? $item['category_name'] ?? '')));
    $nameEn  = (string)($item['name_en'] ?? $item['name'] ?? '');

    if (str_contains($catName, 'bakery') || str_contains($catName, 'dessert') || str_contains($catName, 'pastry')) {
        $bakeryItems[] = $item;
    } elseif (str_starts_with($nameEn, 'V60 ')) {
        $v60Items[] = $item;
    } elseif (str_starts_with($nameEn, 'Espresso ')) {
        $espressoItems[] = $item;
    } else {
        $drinkItems[] = $item;
    }
}

$splitDescAndKcal = static function (?string $raw): array {
    $text = trim((string)$raw);
    $kcal = null;
    if (preg_match('/\((\d+\s*kcal)\)/i', $text, $m)) {
        $kcal = $m[1];
        $text = trim(str_replace($m[0], '', $text));
    }
    return [$text, $kcal];
};

$getBadgeText = static function (string $nameEn): ?string {
    return match ($nameEn) {
        'Cinnabon Zaatar'  => 'Morning Only',
        'Cinnabon Classic' => 'Best Seller',
        'Iced Latte'       => 'Best Seller',
        'Alfredo'          => 'Barista Pick',
        default            => null,
    };
};

$resolveImg = static function (?string $imgPath): string {
    $clean = ltrim((string)$imgPath, '/');
    if ($clean === '' || !file_exists(__DIR__ . '/../../../' . $clean)) {
        return url('public/images/menu/americano.jpg');
    }
    return url($clean);
};
?>

<style>
    .buna-catalog-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }
    .buna-search-wrap {
        position: relative;
        width: 260px;
        max-width: 100%;
    }
    .buna-search-input {
        width: 100%;
        min-height: 44px;
        padding: 9px 14px 9px 38px;
        border: 1.5px solid var(--color-border);
        border-radius: 999px;
        background: #ffffff;
        font-size: 0.9rem;
        color: var(--color-secondary);
        outline: none;
        transition: border-color 0.2s;
    }
    .buna-search-input:focus {
        border-color: var(--color-primary);
    }
    .buna-search-icon {
        position: absolute;
        left: 13px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--color-text-subtle);
        pointer-events: none;
        display: inline-flex;
    }
    .buna-tabs-sticky {
        position: sticky;
        top: var(--header-height);
        z-index: 40;
        background: rgba(251, 246, 239, 0.94);
        backdrop-filter: blur(8px);
        display: flex;
        gap: 8px;
        border-bottom: 1.5px solid var(--color-border);
        margin-bottom: 24px;
        padding-top: 4px;
    }
    .buna-tab-btn {
        background: none;
        border: none;
        border-bottom: 2.5px solid transparent;
        min-height: 44px;
        padding: 10px 18px;
        font-size: 0.96rem;
        font-weight: 700;
        color: var(--color-text-muted);
        cursor: pointer;
        margin-bottom: -1.5px;
        transition: color 0.15s, border-color 0.15s;
    }
    .buna-tab-btn.active {
        color: var(--color-secondary);
        border-bottom-color: var(--color-primary);
    }
    .buna-sec {
        margin-bottom: 38px;
    }
    .buna-sec-head {
        display: flex;
        align-items: baseline;
        gap: 10px;
        margin-bottom: 18px;
        padding-bottom: 8px;
        border-bottom: 1px solid var(--color-border);
    }
    .buna-sec-head h2 {
        font-family: var(--font-display);
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--color-secondary);
        margin: 0;
    }
    .buna-sec-head small {
        font-family: var(--font-ar);
        font-size: 0.88rem;
        color: var(--color-text-subtle);
        font-weight: 600;
    }
    .buna-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 26px 20px;
    }
    @media (max-width: 520px) {
        .buna-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 18px 12px;
        }
        .buna-search-wrap {
            width: 100%;
        }
    }
    .buna-tile {
        display: flex;
        flex-direction: column;
        text-align: center;
    }
    .buna-tile-ph {
        position: relative;
        display: block;
        border-radius: 18px;
        overflow: hidden;
        aspect-ratio: 1 / 1;
        background: #e4d2bc;
        box-shadow: var(--shadow-md);
        cursor: pointer;
        border: none;
        padding: 0;
        width: 100%;
    }
    .buna-tile-ph img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.25s ease;
    }
    .buna-tile-ph:hover img {
        transform: scale(1.04);
    }
    .buna-tile-bdg {
        position: absolute;
        top: 9px;
        inset-inline-end: 9px;
        z-index: 2;
        background: var(--color-secondary);
        color: var(--color-bg);
        font-size: 0.72rem;
        font-weight: 700;
        padding: 5px 11px;
        border-radius: 999px;
        box-shadow: 0 4px 12px rgba(42, 22, 8, 0.26);
        white-space: nowrap;
    }
    .buna-tile-title {
        font-family: var(--font-display);
        margin: 12px 0 4px 0;
        font-size: 1.08rem;
        font-weight: 700;
        color: var(--color-secondary);
        line-height: 1.25;
    }
    .buna-tile-desc {
        margin: 0 0 8px 0;
        font-size: 0.8rem;
        color: var(--color-text-muted);
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 2.2em;
    }
    .buna-kcal-chip {
        display: inline-block;
        align-self: center;
        font-size: 0.72rem;
        font-weight: 700;
        color: var(--color-text-muted);
        background: var(--color-surface-subtle);
        padding: 2px 9px;
        border-radius: 999px;
        margin-bottom: 8px;
        font-variant-numeric: tabular-nums;
    }
    .buna-tile-foot {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-top: auto;
        padding-top: 4px;
    }
    .buna-tile-price {
        font-size: 0.98rem;
        font-weight: 800;
        color: var(--color-primary);
        font-variant-numeric: tabular-nums;
    }
    .buna-tile-add {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        min-height: 44px;
        min-width: 84px;
        border: 1.5px solid var(--color-primary);
        background: #ffffff;
        color: var(--color-primary);
        border-radius: 999px;
        padding: 6px 16px;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
        transition: background-color 0.15s, color 0.15s;
    }
    .buna-tile-add:hover {
        background: var(--color-primary);
        color: #ffffff;
    }
    .buna-variants-wrap {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 6px;
        margin-top: auto;
        padding-top: 4px;
    }
    .buna-var-chip {
        min-height: 40px;
        border: 1.5px solid var(--color-border);
        background: #ffffff;
        color: var(--color-secondary);
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
        transition: border-color 0.15s, background-color 0.15s;
    }
    .buna-var-chip:hover {
        border-color: var(--color-primary);
        background: var(--color-primary-light);
    }
    .buna-var-chip strong {
        color: var(--color-primary);
        margin-inline-start: 4px;
        font-variant-numeric: tabular-nums;
    }
</style>

<div class="container-wide" style="padding-bottom: 40px;">
    <div class="buna-catalog-top">
        <div>
            <h1 class="font-display" style="font-size: 1.85rem; font-weight: 700; color: var(--color-secondary); margin: 0 0 4px 0;">
                Menu
            </h1>
            <p style="font-size: 0.9rem; color: var(--color-text-muted); margin: 0;">
                Specialty Coffee &amp; Cinnabon &middot; <?= e(pluralize(count($items), 'item')) ?>
            </p>
        </div>
        <div class="buna-search-wrap">
            <span class="buna-search-icon"><?= icon('search', 16) ?></span>
            <input type="search" id="menuSearchInput" class="buna-search-input" placeholder="Search drinks or bakery..." aria-label="Search menu items">
        </div>
    </div>

    <!-- Sticky Section Filter Tabs -->
    <div class="buna-tabs-sticky" role="tablist">
        <button type="button" class="buna-tab-btn active" data-buna-tab="all" role="tab" aria-selected="true">All</button>
        <button type="button" class="buna-tab-btn" data-buna-tab="bakery" role="tab" aria-selected="false">Bakery <small style="font-weight:500;color:var(--color-text-subtle);">المخبوزات</small></button>
        <button type="button" class="buna-tab-btn" data-buna-tab="drinks" role="tab" aria-selected="false">Drinks <small style="font-weight:500;color:var(--color-text-subtle);">المشروبات</small></button>
    </div>

    <?php if (empty($items)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><?= icon('coffee', 26) ?></div>
            <h2 class="font-display" style="font-size: 1.25rem; color: var(--color-secondary); margin-bottom: 6px;">Menu is currently empty</h2>
            <p style="color: var(--color-text-muted); margin: 0;">Please check back shortly.</p>
        </div>
    <?php else: ?>
        <!-- BAKERY SECTION -->
        <?php if (!empty($bakeryItems)): ?>
            <section class="buna-sec" data-buna-panel="bakery">
                <div class="buna-sec-head">
                    <h2>Bakery</h2>
                    <small>المخبوزات</small>
                </div>
                <div class="buna-grid">
                    <?php foreach ($bakeryItems as $item): ?>
                        <?php
                            $nameEn = (string)($item['name_en'] ?? $item['name'] ?? '');
                            $badge = $getBadgeText($nameEn);
                            $imgUrl = $resolveImg($item['image'] ?? null);
                            [$desc, $kcal] = $splitDescAndKcal($item['description_en'] ?? $item['description'] ?? '');
                            $searchStr = strtolower($nameEn . ' ' . ($item['name_ar'] ?? '') . ' bakery ' . $desc);
                        ?>
                        <article class="buna-tile" data-menu-item data-search-target="<?= e($searchStr) ?>">
                            <button
                                type="button"
                                class="buna-tile-ph"
                                <?php if ((int)$item['is_available'] === 1): ?>
                                    data-open-customizer
                                    data-item-id="<?= (int)$item['id'] ?>"
                                    data-item-name="<?= e($item['name']) ?>"
                                    data-item-price="<?= (float)$item['price'] ?>"
                                    data-item-options="<?= e(json_encode($item['options'] ?? [], JSON_UNESCAPED_UNICODE)) ?>"
                                <?php endif; ?>
                                aria-label="Customize <?= e($item['name']) ?>"
                            >
                                <img src="<?= e($imgUrl) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                                <?php if ($badge !== null): ?>
                                    <span class="buna-tile-bdg"><?= e($badge) ?></span>
                                <?php endif; ?>
                            </button>
                            <h3 class="buna-tile-title"><?= e($item['name']) ?></h3>
                            <p class="buna-tile-desc"><?= e($desc) ?></p>
                            <?php if ($kcal !== null): ?>
                                <span class="buna-kcal-chip"><?= e($kcal) ?></span>
                            <?php endif; ?>
                            <div class="buna-tile-foot">
                                <span class="buna-tile-price"><?= e(format_price($item['price'])) ?></span>
                                <?php if ((int)$item['is_available'] === 1): ?>
                                    <button
                                        type="button"
                                        class="buna-tile-add"
                                        data-open-customizer
                                        data-item-id="<?= (int)$item['id'] ?>"
                                        data-item-name="<?= e($item['name']) ?>"
                                        data-item-price="<?= (float)$item['price'] ?>"
                                        data-item-options="<?= e(json_encode($item['options'] ?? [], JSON_UNESCAPED_UNICODE)) ?>"
                                    >
                                        <?= icon('plus', 14) ?> <span>Add</span>
                                    </button>
                                <?php else: ?>
                                    <span class="badge badge-soldout">Sold Out</span>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- DRINKS SECTION -->
        <section class="buna-sec" data-buna-panel="drinks">
            <div class="buna-sec-head">
                <h2>Drinks</h2>
                <small>المشروبات</small>
            </div>
            <div class="buna-grid">
                <!-- Grouped V60 Tile -->
                <?php if (!empty($v60Items)): ?>
                    <?php
                        $v60Img = $resolveImg($v60Items[0]['image'] ?? 'public/images/menu/v60.jpg');
                        $v60Search = strtolower('v60 pour-over ethiopia el salvador yemen ' . implode(' ', array_column($v60Items, 'name_en')));
                    ?>
                    <article class="buna-tile" data-menu-item data-search-target="<?= e($v60Search) ?>">
                        <div class="buna-tile-ph" style="cursor: default;">
                            <img src="<?= e($v60Img) ?>" alt="V60 Pour-over" loading="lazy">
                        </div>
                        <h3 class="buna-tile-title">V60 Pour-over</h3>
                        <p class="buna-tile-desc">Filter coffee that shows off each origin. Pick yours (Hot or Cold).</p>
                        <span class="buna-kcal-chip">5 kcal</span>
                        <div class="buna-variants-wrap">
                            <?php foreach ($v60Items as $v60): ?>
                                <?php $origin = trim(str_replace('V60', '', (string)($v60['name_en'] ?? $v60['name']))); ?>
                                <button
                                    type="button"
                                    class="buna-var-chip"
                                    data-open-customizer
                                    data-item-id="<?= (int)$v60['id'] ?>"
                                    data-item-name="<?= e($v60['name']) ?>"
                                    data-item-price="<?= (float)$v60['price'] ?>"
                                    data-item-options="<?= e(json_encode($v60['options'] ?? [], JSON_UNESCAPED_UNICODE)) ?>"
                                >
                                    <?= e($origin) ?> <strong><?= e(format_price($v60['price'])) ?></strong>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endif; ?>

                <!-- Grouped Espresso Tile -->
                <?php if (!empty($espressoItems)): ?>
                    <?php
                        $espImg = $resolveImg($espressoItems[0]['image'] ?? 'public/images/menu/espresso.jpg');
                        $espSearch = strtolower('espresso brazil el salvador hamid ananadosh ' . implode(' ', array_column($espressoItems, 'name_en')));
                    ?>
                    <article class="buna-tile" data-menu-item data-search-target="<?= e($espSearch) ?>">
                        <div class="buna-tile-ph" style="cursor: default;">
                            <img src="<?= e($espImg) ?>" alt="Espresso" loading="lazy">
                        </div>
                        <h3 class="buna-tile-title">Espresso</h3>
                        <p class="buna-tile-desc">A concentrated shot from specialty origins.</p>
                        <span class="buna-kcal-chip">5 kcal</span>
                        <div class="buna-variants-wrap">
                            <?php foreach ($espressoItems as $esp): ?>
                                <?php $origin = trim(str_replace('Espresso', '', (string)($esp['name_en'] ?? $esp['name']))); ?>
                                <button
                                    type="button"
                                    class="buna-var-chip"
                                    data-open-customizer
                                    data-item-id="<?= (int)$esp['id'] ?>"
                                    data-item-name="<?= e($esp['name']) ?>"
                                    data-item-price="<?= (float)$esp['price'] ?>"
                                    data-item-options="<?= e(json_encode($esp['options'] ?? [], JSON_UNESCAPED_UNICODE)) ?>"
                                >
                                    <?= e($origin) ?> <strong><?= e(format_price($esp['price'])) ?></strong>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endif; ?>

                <!-- Regular Drink Tiles -->
                <?php foreach ($drinkItems as $item): ?>
                    <?php
                        $nameEn = (string)($item['name_en'] ?? $item['name'] ?? '');
                        $badge = $getBadgeText($nameEn);
                        $imgUrl = ($nameEn === 'Water')
                            ? $resolveImg('public/images/menu/water.jpg')
                            : $resolveImg($item['image'] ?? null);
                        [$desc, $kcal] = $splitDescAndKcal($item['description_en'] ?? $item['description'] ?? '');
                        $searchStr = strtolower($nameEn . ' ' . ($item['name_ar'] ?? '') . ' drinks ' . $desc);
                    ?>
                    <article class="buna-tile" data-menu-item data-search-target="<?= e($searchStr) ?>">
                        <button
                            type="button"
                            class="buna-tile-ph"
                            <?php if ((int)$item['is_available'] === 1): ?>
                                data-open-customizer
                                data-item-id="<?= (int)$item['id'] ?>"
                                data-item-name="<?= e($item['name']) ?>"
                                data-item-price="<?= (float)$item['price'] ?>"
                                data-item-options="<?= e(json_encode($item['options'] ?? [], JSON_UNESCAPED_UNICODE)) ?>"
                            <?php endif; ?>
                            aria-label="Customize <?= e($item['name']) ?>"
                        >
                            <img src="<?= e($imgUrl) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                            <?php if ($badge !== null): ?>
                                <span class="buna-tile-bdg"><?= e($badge) ?></span>
                            <?php endif; ?>
                        </button>
                        <h3 class="buna-tile-title"><?= e($item['name']) ?></h3>
                        <p class="buna-tile-desc"><?= e($desc) ?></p>
                        <?php if ($kcal !== null): ?>
                            <span class="buna-kcal-chip"><?= e($kcal) ?></span>
                        <?php endif; ?>
                        <div class="buna-tile-foot">
                            <span class="buna-tile-price"><?= e(format_price($item['price'])) ?></span>
                            <?php if ((int)$item['is_available'] === 1): ?>
                                <button
                                    type="button"
                                    class="buna-tile-add"
                                    data-open-customizer
                                    data-item-id="<?= (int)$item['id'] ?>"
                                    data-item-name="<?= e($item['name']) ?>"
                                    data-item-price="<?= (float)$item['price'] ?>"
                                    data-item-options="<?= e(json_encode($item['options'] ?? [], JSON_UNESCAPED_UNICODE)) ?>"
                                >
                                    <?= icon('plus', 14) ?> <span>Add</span>
                                </button>
                            <?php else: ?>
                                <span class="badge badge-soldout">Sold Out</span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../partials/customizer_modal.php'; ?>
<script src="<?= e(url('public/js/cart.js?v=4.0')) ?>"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tabBtns = document.querySelectorAll('[data-buna-tab]');
        const panels = document.querySelectorAll('[data-buna-panel]');
        const searchInput = document.getElementById('menuSearchInput');
        let activeTab = 'all';

        function applyTab(tab) {
            activeTab = tab;
            tabBtns.forEach((b) => {
                const isActive = b.getAttribute('data-buna-tab') === tab;
                b.classList.toggle('active', isActive);
                b.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });
            panels.forEach((p) => {
                const key = p.getAttribute('data-buna-panel');
                p.style.display = (tab === 'all' || tab === key) ? 'block' : 'none';
            });
        }

        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (searchInput) searchInput.value = '';
                document.querySelectorAll('[data-menu-item]').forEach((el) => (el.style.display = 'flex'));
                applyTab(btn.getAttribute('data-buna-tab'));
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                const q = e.target.value.trim().toLowerCase();
                if (q === '') {
                    document.querySelectorAll('[data-menu-item]').forEach((el) => (el.style.display = 'flex'));
                    applyTab(activeTab);
                    return;
                }
                panels.forEach((p) => (p.style.display = 'block'));
                document.querySelectorAll('[data-menu-item]').forEach((el) => {
                    const txt = el.getAttribute('data-search-target') || '';
                    el.style.display = txt.includes(q) ? 'flex' : 'none';
                });
                panels.forEach((p) => {
                    const hasVisible = Array.from(p.querySelectorAll('[data-menu-item]')).some(
                        (el) => el.style.display !== 'none'
                    );
                    p.style.display = hasVisible ? 'block' : 'none';
                });
            });
        }
    });
</script>
