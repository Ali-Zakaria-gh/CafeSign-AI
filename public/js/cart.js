/**
 * CafeSign - Client-Side Cart & Customizer Modal (ORD-01, ORD-02)
 * Vanilla JavaScript, zero external dependencies.
 */

document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('itemCustomizerModal');
    if (!modal) return;

    const modalTitle   = document.getElementById('modalItemTitle');
    const modalBasePrc = document.getElementById('modalItemBasePrice');
    const modalBody    = document.getElementById('modalItemOptions');
    const modalItemId  = document.getElementById('modalItemId');
    const modalTotal   = document.getElementById('modalCalculatedTotal');
    const modalQtyVal  = document.getElementById('modalQtyVal');
    const modalQtyInp  = document.getElementById('modalQtyInput');
    const qtyPlus      = document.getElementById('modalQtyPlus');
    const qtyMinus     = document.getElementById('modalQtyMinus');
    const closeBtns    = modal.querySelectorAll('[data-close-modal]');

    let currentBasePrice = 0.00;
    let currentQty = 1;

    // Helper: format price
    const isRtl = document.documentElement.getAttribute('dir') === 'rtl';
    const currencySym = isRtl ? 'ر.س' : 'SAR';

    function formatMoney(amount) {
        const num = amount.toFixed(2);
        return isRtl ? (num + ' ' + currencySym) : (num + ' ' + currencySym);
    }

    function calculateModalTotal() {
        let optionsSum = 0.00;
        const checkedInputs = modalBody.querySelectorAll('input:checked');
        checkedInputs.forEach(input => {
            const priceChange = parseFloat(input.getAttribute('data-price-change') || 0);
            optionsSum += priceChange;
        });

        const singleItemPrice = currentBasePrice + optionsSum;
        const total = singleItemPrice * currentQty;
        if (modalTotal) {
            modalTotal.textContent = formatMoney(total);
        }
    }

    // Open Modal when customer clicks "Customize & Add"
    const triggers = document.querySelectorAll('[data-open-customizer]');
    triggers.forEach(btn => {
        btn.addEventListener('click', () => {
            const itemId    = btn.getAttribute('data-item-id');
            const itemName  = btn.getAttribute('data-item-name');
            const basePrice = parseFloat(btn.getAttribute('data-item-price') || 0);
            const rawOpts   = btn.getAttribute('data-item-options');

            let optionsGrouped = {};
            try {
                optionsGrouped = JSON.parse(rawOpts || '{}');
            } catch (e) {
                optionsGrouped = {};
            }

            currentBasePrice = basePrice;
            currentQty = 1;
            if (modalQtyVal) modalQtyVal.textContent = '1';
            if (modalQtyInp) modalQtyInp.value = '1';
            if (modalItemId) modalItemId.value = itemId;
            if (modalTitle) modalTitle.textContent = itemName;
            if (modalBasePrc) modalBasePrc.textContent = formatMoney(basePrice);

            // Populate options HTML
            modalBody.innerHTML = '';
            const types = Object.keys(optionsGrouped);

            if (types.length === 0) {
                modalBody.innerHTML = '<p style="color: var(--color-text-muted); font-size: 0.9rem;">' +
                    (isRtl ? 'لا توجد خيارات إضافية لهذا الصنف.' : 'No additional options for this item.') + '</p>';
            } else {
                types.forEach(type => {
                    const groupTitle = document.createElement('div');
                    groupTitle.className = 'option-group-title';

                    let typeLabel = type;
                    const transMap = {
                        size: isRtl ? 'الحجم' : 'Size',
                        milk: isRtl ? 'نوع الحليب' : 'Milk Type',
                        sugar: isRtl ? 'مستوى السكر' : 'Sugar Level',
                        temperature: isRtl ? 'درجة الحرارة' : 'Temperature',
                        extra: isRtl ? 'إضافات مميزة' : 'Extras',
                    };
                    typeLabel = transMap[type] || type;
                    groupTitle.textContent = typeLabel;
                    modalBody.appendChild(groupTitle);

                    const chipsContainer = document.createElement('div');
                    chipsContainer.className = 'option-chips-container';

                    const isMultiple = (type === 'extra');
                    const inputType = isMultiple ? 'checkbox' : 'radio';
                    const inputName = isMultiple ? 'option_ids[]' : ('option_' + type);

                    optionsGrouped[type].forEach((opt, index) => {
                        const label = document.createElement('label');
                        label.className = 'chip-label';

                        const input = document.createElement('input');
                        input.type = inputType;
                        input.name = inputName;
                        input.value = opt.id;
                        input.setAttribute('data-price-change', opt.price_change);

                        // Select first radio option by default for size/temp
                        if (!isMultiple && index === 0) {
                            input.checked = true;
                        }

                        input.addEventListener('change', calculateModalTotal);

                        const span = document.createElement('span');
                        span.className = 'chip-box';

                        let optText = opt.name;
                        const pChange = parseFloat(opt.price_change);
                        if (pChange > 0) {
                            optText += ' (+' + formatMoney(pChange) + ')';
                        }
                        span.textContent = optText;

                        label.appendChild(input);
                        label.appendChild(span);
                        chipsContainer.appendChild(label);
                    });

                    modalBody.appendChild(chipsContainer);
                });
            }

            // Calculate initial total
            calculateModalTotal();

            // Show modal
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    });

    // Close Modal
    function closeModal() {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }

    closeBtns.forEach(btn => btn.addEventListener('click', closeModal));
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    // Quantity Stepper in modal
    if (qtyPlus) {
        qtyPlus.addEventListener('click', () => {
            currentQty++;
            if (modalQtyVal) modalQtyVal.textContent = currentQty;
            if (modalQtyInp) modalQtyInp.value = currentQty;
            calculateModalTotal();
        });
    }

    if (qtyMinus) {
        qtyMinus.addEventListener('click', () => {
            if (currentQty > 1) {
                currentQty--;
                if (modalQtyVal) modalQtyVal.textContent = currentQty;
                if (modalQtyInp) modalQtyInp.value = currentQty;
                calculateModalTotal();
            }
        });
    }

    // Modal Add Form submission via AJAX with instant toast & badge bump
    const addForm = document.getElementById('modalAddForm');
    if (addForm) {
        addForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = addForm.querySelector('[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const res = await fetch(addForm.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(addForm),
                });
                const json = await res.json();
                if (res.ok && json && json.ok && json.data) {
                    closeModal();
                    const totalStr = typeof json.data.total === 'number'
                        ? json.data.total.toFixed(2) + ' SAR'
                        : '';
                    if (window.BunaUI) {
                        window.BunaUI.bumpCartBadge(Number(json.data.count || 0), totalStr);
                        window.BunaUI.toast('Added to your order!', 'success');
                    }
                } else {
                    if (window.BunaUI) {
                        window.BunaUI.toast((json && json.error) || 'Could not add item.', 'error');
                    }
                }
            } catch (err) {
                addForm.submit();
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }
});
