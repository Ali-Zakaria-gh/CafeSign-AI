/**
 * buna bet (CafeSign) - Global Client-Side UI Helpers
 * Vanilla JavaScript, zero external dependencies.
 */

(function () {
    'use strict';

    function ensureToastWrap() {
        let wrap = document.getElementById('bunaToastWrap');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.id = 'bunaToastWrap';
            wrap.className = 'buna-toast-wrap';
            wrap.setAttribute('aria-live', 'polite');
            document.body.appendChild(wrap);
        }
        return wrap;
    }

    function toast(message, type = 'info', durationMs = 3400) {
        if (!message) return;
        const wrap = ensureToastWrap();
        const el = document.createElement('div');
        el.className = 'buna-toast ' + type;
        el.textContent = message;
        wrap.appendChild(el);
        setTimeout(() => {
            el.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
            el.style.opacity = '0';
            el.style.transform = 'translateY(-6px)';
            setTimeout(() => el.remove(), 260);
        }, durationMs);
    }

    function confirmDialog({ title = 'Confirm Action', message = 'Are you sure?', confirmText = 'Confirm', cancelText = 'Cancel', danger = false } = {}) {
        return new Promise((resolve) => {
            let overlay = document.getElementById('bunaConfirmOverlay');
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.id = 'bunaConfirmOverlay';
                overlay.className = 'buna-confirm-overlay';
                overlay.innerHTML = `
                    <div class="buna-confirm-card" role="dialog" aria-modal="true" aria-labelledby="bunaConfirmTitle">
                        <h3 id="bunaConfirmTitle" style="font-size:1.15rem;font-weight:800;color:var(--color-secondary);margin:0 0 8px 0;"></h3>
                        <p id="bunaConfirmMsg" style="font-size:0.92rem;color:var(--color-text-muted);margin:0 0 20px 0;line-height:1.5;"></p>
                        <div style="display:flex;justify-content:flex-end;gap:10px;">
                            <button type="button" id="bunaConfirmCancel" class="btn btn-outline btn-sm"></button>
                            <button type="button" id="bunaConfirmOk" class="btn btn-primary btn-sm"></button>
                        </div>
                    </div>`;
                document.body.appendChild(overlay);
            }

            const titleEl = overlay.querySelector('#bunaConfirmTitle');
            const msgEl = overlay.querySelector('#bunaConfirmMsg');
            const btnCancel = overlay.querySelector('#bunaConfirmCancel');
            const btnOk = overlay.querySelector('#bunaConfirmOk');

            titleEl.textContent = title;
            msgEl.textContent = message;
            btnCancel.textContent = cancelText;
            btnOk.textContent = confirmText;
            btnOk.style.background = danger ? 'var(--color-danger)' : '';
            btnOk.style.borderColor = danger ? 'var(--color-danger)' : '';

            function cleanup(result) {
                overlay.classList.remove('open');
                btnCancel.removeEventListener('click', onCancel);
                btnOk.removeEventListener('click', onOk);
                overlay.removeEventListener('click', onBackdrop);
                resolve(result);
            }
            function onCancel() { cleanup(false); }
            function onOk() { cleanup(true); }
            function onBackdrop(e) { if (e.target === overlay) cleanup(false); }

            btnCancel.addEventListener('click', onCancel);
            btnOk.addEventListener('click', onOk);
            overlay.addEventListener('click', onBackdrop);
            overlay.classList.add('open');
            btnOk.focus();
        });
    }

    function bumpCartBadge(count, totalFormatted) {
        document.querySelectorAll('.cart-badge').forEach((badge) => {
            badge.textContent = String(count);
            badge.style.display = count > 0 ? 'inline-flex' : 'none';
            badge.classList.remove('bump');
            void badge.offsetWidth;
            badge.classList.add('bump');
        });
        const sticky = document.getElementById('mobileStickyCart');
        if (sticky) {
            sticky.classList.toggle('visible', count > 0);
            const cntEl = sticky.querySelector('[data-sticky-count]');
            const totEl = sticky.querySelector('[data-sticky-total]');
            if (cntEl) cntEl.textContent = count === 1 ? '1 item' : `${count} items`;
            if (totEl && totalFormatted) totEl.textContent = totalFormatted;
        }
    }

    window.BunaUI = { toast, confirm: confirmDialog, bumpCartBadge };

    document.addEventListener('DOMContentLoaded', () => {
        // Account dropdown toggle
        const accBtn = document.getElementById('accountChipBtn');
        const accMenu = document.getElementById('accountDropdown');
        if (accBtn && accMenu) {
            accBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const open = accMenu.classList.toggle('open');
                accBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            document.addEventListener('click', (e) => {
                if (!accMenu.contains(e.target) && e.target !== accBtn) {
                    accMenu.classList.remove('open');
                    accBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        // Language selector (if present)
        document.querySelectorAll('[data-lang-switch]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetLang = btn.getAttribute('data-lang-switch');
                if (targetLang) {
                    window.location.href = window.location.pathname + '?lang=' + targetLang;
                }
            });
        });

        // Confirm forms using data-confirm
        document.addEventListener('submit', async (e) => {
            const form = e.target;
            if (!form || !form.matches('[data-confirm]')) return;
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();
            const ok = await confirmDialog({
                title: form.dataset.confirmTitle || 'Confirm Action',
                message: form.dataset.confirm,
                confirmText: form.dataset.confirmOk || 'Confirm',
                danger: form.dataset.confirmDanger === '1',
            });
            if (ok) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });

        // Auto-hide flash alerts
        document.querySelectorAll('.alert:not(.alert-persistent)').forEach((alert) => {
            setTimeout(() => {
                alert.style.transition = 'opacity 0.4s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 400);
            }, 5000);
        });
    });
})();
