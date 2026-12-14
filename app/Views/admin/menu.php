<?php
/**
 * CafeSign - Admin Menu & Catalog Management View (ADM-01)
 */
?>
<div style="margin-bottom: var(--space-md);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--color-text-main); margin-bottom: 4px;">
                ☕ Menu & Catalog Management (ADM-01)
            </h1>
            <p style="font-size: 0.9rem; color: var(--color-text-muted);">
                Add items, edit prices, upload images, and toggle availability immediately
            </p>
        </div>

        <div>
            <button type="button" class="btn btn-primary" onclick="openItemModal()">
                + Add New Item
            </button>
        </div>
    </div>
</div>

<!-- Menu Items Table Card -->
<div class="card" style="background: #ffffff; margin-bottom: var(--space-xl);">
    <div class="card-body" style="padding: 0;">
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: start; font-size: 0.92rem;">
                <thead>
                    <tr style="background: var(--color-surface-subtle); border-bottom: 2px solid var(--color-border); color: var(--color-text-main);">
                        <th style="padding: 12px 16px;">#</th>
                        <th style="padding: 12px 16px;">Item Name</th>
                        <th style="padding: 12px 16px;">Category</th>
                        <th style="padding: 12px 16px;">Base Price</th>
                        <th style="padding: 12px 16px; text-align: center;">Availability</th>
                        <th style="padding: 12px 16px; text-align: end;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                        <tr style="border-bottom: 1px solid var(--color-border-subtle);">
                            <td style="padding: 12px 16px; font-weight: 700; color: var(--color-text-muted);"><?= (int)$it['id'] ?></td>
                            <td style="padding: 12px 16px; font-weight: 800; color: var(--color-text-main);">
                                <?= e($it['name_en']) ?>
                            </td>
                            <td style="padding: 12px 16px;">
                                <span class="badge" style="background: var(--color-surface-subtle); color: var(--color-text-main); border: 1px solid var(--color-border);">
                                    <?= e($it['category_name_en'] ?? '') ?>
                                </span>
                            </td>
                            <td style="padding: 12px 16px; font-weight: 800; color: var(--color-primary);">
                                <?= e(format_price($it['price'])) ?>
                            </td>
                            <td style="padding: 12px 16px; text-align: center;">
                                <form action="<?= e(url('/admin/menu/toggle-availability')) ?>" method="POST" style="display: inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                    <button
                                        type="submit"
                                        class="badge <?= (int)$it['is_available'] === 1 ? 'badge-available' : 'badge-soldout' ?>"
                                        style="cursor: pointer; border-radius: var(--radius-full); padding: 5px 12px;"
                                        title="Click to toggle availability"
                                    >
                                        <?= (int)$it['is_available'] === 1 ? '✓ Available' : '✕ Sold Out' ?>
                                    </button>
                                </form>
                            </td>
                            <td style="padding: 12px 16px; text-align: end;">
                                <div style="display: inline-flex; gap: 6px;">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline"
                                        onclick='editItem(<?= json_encode($it, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                        style="padding: 4px 10px;"
                                    >
                                        ✏️ Edit
                                    </button>

                                    <form action="<?= e(url('/admin/menu/delete')) ?>" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this item?');" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline" style="color: var(--color-danger); border-color: #fca5a5; padding: 4px 8px;">
                                            🗑️
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Category Management Card (ADM-01) -->
<div class="card" style="background: #ffffff; margin-bottom: var(--space-xl);">
    <div class="card-body">
        <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--color-text-main); margin-bottom: var(--space-md);">
            🗂️ Category Management
        </h2>
        <form action="<?= e(url('/admin/categories/save')) ?>" method="POST" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: end; margin-bottom: var(--space-md);">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="0">
            <input type="hidden" name="is_active" value="1">
            <div>
                <label class="form-label" style="font-size: 0.85rem; font-weight: 700;">Category Name</label>
                <input type="text" name="name_en" class="form-control" required placeholder="Bakery">
                <input type="hidden" name="name_ar" value="">
            </div>
            <div style="width: 90px;">
                <label class="form-label" style="font-size: 0.85rem; font-weight: 700;">Sort</label>
                <input type="number" name="sort_order" class="form-control" value="5">
            </div>
            <button type="submit" class="btn btn-primary">+ Add Category</button>
        </form>
        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
            <?php foreach ($categories as $cat): ?>
                <div style="display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-surface-subtle);">
                    <span style="font-weight: 700;"><?= e($cat['name_en']) ?></span>
                    <form action="<?= e(url('/admin/categories/delete')) ?>" method="POST" style="display: inline;" onsubmit="return confirm('Delete this category?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                        <button type="submit" style="background: none; border: none; cursor: pointer; color: var(--color-danger); font-weight: 700;" title="Delete">✕</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal Dialog for Add / Edit Menu Item (Vanilla JS) -->
<div id="itemModal" class="modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(30,19,12,0.6); z-index: 9999; align-items: center; justify-content: center; padding: var(--space-md);">
    <div class="card" style="width: 100%; max-width: 580px; max-height: 90vh; overflow-y: auto; background: #ffffff; box-shadow: var(--shadow-lg);">
        <div class="card-body" style="padding: var(--space-lg);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-md); border-bottom: 1px solid var(--color-border); padding-bottom: 8px;">
                <h2 id="modalTitle" style="font-size: 1.25rem; font-weight: 800; color: var(--color-text-main); margin: 0;">
                    + Add New Item
                </h2>
                <button type="button" onclick="closeItemModal()" style="background: transparent; border: none; font-size: 1.5rem; cursor: pointer; color: var(--color-text-muted);">✕</button>
            </div>

            <form action="<?= e(url('/admin/menu/save')) ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" id="itemId" name="id" value="0">

                <div class="form-group" style="margin-bottom: var(--space-sm);">
                    <label for="itemCategory" class="form-label" style="font-weight: 700;">Category</label>
                    <select id="itemCategory" name="category_id" class="form-control" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name_en']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: var(--space-sm);">
                    <label for="itemNameEn" class="form-label" style="font-weight: 700;">Item Name</label>
                    <input type="text" id="itemNameEn" name="name_en" class="form-control" required placeholder="Flat White">
                    <input type="hidden" id="itemNameAr" name="name_ar" value="">
                </div>

                <div class="form-group" style="margin-bottom: var(--space-sm);">
                    <label for="itemPrice" class="form-label" style="font-weight: 700;">Base Price (SAR)</label>
                    <input type="number" step="0.25" min="0" id="itemPrice" name="price" class="form-control" required placeholder="18.00">
                </div>

                <div class="form-group" style="margin-bottom: var(--space-sm);">
                    <label for="itemDescEn" class="form-label" style="font-weight: 700;">Description</label>
                    <textarea id="itemDescEn" name="description_en" class="form-control" rows="2" placeholder="Rich espresso microfoam blend"></textarea>
                    <input type="hidden" id="itemDescAr" name="description_ar" value="">
                </div>

                <div class="form-group" style="margin-bottom: var(--space-md);">
                    <label for="itemImageFile" class="form-label" style="font-weight: 700;">Upload Item Image (JPG/PNG/WEBP, max 2MB)</label>
                    <input type="file" id="itemImageFile" name="image_file" accept="image/jpeg,image/png,image/webp" class="form-control" style="margin-bottom: 8px;">
                    <label for="itemImage" class="form-label" style="font-weight: 600; font-size: 0.85rem; color: var(--color-text-muted);">Or current image path</label>
                    <input type="text" id="itemImage" name="image" class="form-control" value="public/images/espresso.jpg" placeholder="public/images/item.jpg">
                </div>

                <div class="form-group" style="margin-bottom: var(--space-lg);">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" id="itemAvailable" name="is_available" value="1" checked style="width: 18px; height: 18px;">
                        <span style="font-weight: 700;">Available for ordering immediately</span>
                    </label>
                </div>

                <div style="display: flex; gap: var(--space-sm);">
                    <button type="button" class="btn btn-outline" onclick="closeItemModal()" style="flex: 1;">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" style="flex: 2;">
                        Save Item
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openItemModal() {
    document.getElementById('modalTitle').textContent = '+ Add New Item';
    document.getElementById('itemId').value = '0';
    document.getElementById('itemNameAr').value = '';
    document.getElementById('itemNameEn').value = '';
    document.getElementById('itemPrice').value = '';
    document.getElementById('itemDescAr').value = '';
    document.getElementById('itemDescEn').value = '';
    document.getElementById('itemAvailable').checked = true;
    document.getElementById('itemModal').style.display = 'flex';
}

function closeItemModal() {
    document.getElementById('itemModal').style.display = 'none';
}

function editItem(item) {
    document.getElementById('modalTitle').textContent = '✏️ Edit Item: ' + item.name_en;
    document.getElementById('itemId').value = item.id;
    document.getElementById('itemCategory').value = item.category_id;
    document.getElementById('itemNameAr').value = item.name_ar;
    document.getElementById('itemNameEn').value = item.name_en;
    document.getElementById('itemPrice').value = item.price;
    document.getElementById('itemDescAr').value = item.description_ar || '';
    document.getElementById('itemDescEn').value = item.description_en || '';
    document.getElementById('itemImage').value = item.image || 'public/images/espresso.jpg';
    document.getElementById('itemAvailable').checked = (parseInt(item.is_available, 10) === 1);
    document.getElementById('itemModal').style.display = 'flex';
}
</script>
