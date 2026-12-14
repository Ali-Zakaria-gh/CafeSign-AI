<?php
/**
 * CafeSign - Item Customizer Modal Partial (ORD-01, ORD-02)
 */
?>
<div id="itemCustomizerModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalItemTitle">
    <div class="modal-dialog">
        <form id="modalAddForm" action="<?= e(url('/cart/add')) ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" id="modalItemId" name="item_id" value="">
            <input type="hidden" id="modalQtyInput" name="quantity" value="1">

            <!-- Modal Header -->
            <div class="modal-header">
                <div>
                    <h2 id="modalItemTitle">...</h2>
                    <span id="modalItemBasePrice" style="font-size: 0.95rem; font-weight: 700; color: var(--color-primary);">...</span>
                </div>
                <button type="button" class="modal-close-btn" data-close-modal aria-label="Close modal">&times;</button>
            </div>

            <!-- Modal Body (Dynamic Options) -->
            <div class="modal-body">
                <div id="modalItemOptions">
                    <!-- Populated dynamically via JS -->
                </div>

                <!-- Special Notes for Item (ORD-05) -->
                <div class="form-group" style="margin-top: var(--space-md);">
                    <label for="modalItemNotes" class="form-label" style="font-size: 0.85rem;">
                        <?= e(__('order_notes_label')) ?>
                    </label>
                    <input
                        type="text"
                        id="modalItemNotes"
                        name="notes"
                        class="form-control"
                        placeholder="<?= e(__('order_notes_placeholder')) ?>"
                        style="min-height: 40px; font-size: 0.9rem;"
                    >
                </div>
            </div>

            <!-- Modal Footer (Quantity Stepper & Add Button) -->
            <div class="modal-footer">
                <div class="quantity-stepper" aria-label="<?= e(__('quantity')) ?>">
                    <button type="button" class="qty-btn" id="modalQtyMinus" aria-label="Decrease quantity">-</button>
                    <span class="qty-val" id="modalQtyVal">1</span>
                    <button type="button" class="qty-btn" id="modalQtyPlus" aria-label="Increase quantity">+</button>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="flex: 1;">
                    <span><?= e(__('add_to_cart')) ?></span>
                    <span id="modalCalculatedTotal" style="font-weight: 800; margin-inline-start: 6px;">0.00</span>
                </button>
            </div>
        </form>
    </div>
</div>
