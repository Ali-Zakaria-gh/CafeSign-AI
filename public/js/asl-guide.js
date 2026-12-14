/**
 * buna bet (CafeSign) - Visual ASL Sign & Menu Code Guide
 * Renders a tabbed visual catalog (Items | Alphabet | Words),
 * Letter Detail popover/sheet with keyboard navigation,
 * mobile bottom sheet, image fallback tiles, and live recognition sync.
 */
(function () {
    'use strict';

    const cfg = window.CAFESIGN_AI_CONFIG || {};
    const Core = window.BunaSignCore;
    const BASE = cfg.baseUrl || '/';
    const ALL_LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('');
    const MOVING_LETTERS = new Set(['J', 'Z']);

    const STANDALONE_WORDS = [
        { word: 'Water', role: 'Item', desc: 'Adds Water directly to your order' },
        { word: 'Cake', role: 'Item', desc: 'Adds Coconut Cake (when no modifier is active)' },
        { word: 'Cookie', role: 'Item', desc: 'Adds Cookies directly to your order' },
    ];

    const MODIFIER_WORDS = [
        { word: 'Hot', role: 'Temp', desc: 'Sets temperature to Hot' },
        { word: 'Cold', role: 'Temp', desc: 'Sets temperature to Cold / Iced' },
        { word: 'Ice', role: 'Temp', desc: 'Adds Iced preference' },
        { word: 'Chocolate', role: 'Flavor', desc: 'Combine with C for Cinnabon Chocolate' },
        { word: 'Coffee', role: 'Context', desc: 'Combine with C or D for Coffee of the Day' },
        { word: 'Less', role: 'Preference', desc: 'Lighter / smaller preference note' },
        { word: 'More', role: 'Preference', desc: 'Extra / larger preference note' },
        { word: 'Sweet', role: 'Preference', desc: 'Sweeter preference note' },
        { word: 'Vanilla', role: 'Flavor', desc: 'Vanilla flavor note' },
        { word: 'No', role: 'Control', desc: 'Undoes the last letter or choice' },
    ];

    let manifest = null;
    let menuEntries = []; // { code, l1, l2, name, price, category, item }
    let usedLetters = new Set();
    let activeTab = 'items';
    let activeCat = 'all';
    let searchQuery = '';
    let activePrefixFilter = null;

    let detailLetter = null;
    let lastFocusedEl = null;

    const rootEl = document.getElementById('aslGuideCard');
    const mobileOpenBtn = document.getElementById('btnOpenMobileGuide');
    const mobileSheetOverlay = document.getElementById('aslMobileSheetOverlay');
    const mobileSheetBody = document.getElementById('aslMobileSheetBody');
    const mobileSheetClose = document.getElementById('btnCloseMobileGuide');

    function thumbUrl(letter) {
        if (manifest && manifest.letters && manifest.letters[letter]) {
            return BASE + manifest.letters[letter].thumb;
        }
        return BASE + `public/images/asl/thumb/${letter}.jpg`;
    }

    function largeUrl(letter) {
        if (manifest && manifest.letters && manifest.letters[letter]) {
            return BASE + manifest.letters[letter].large;
        }
        return BASE + `public/images/asl/large/${letter}.jpg`;
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatPrice(val) {
        return Number(val || 0).toFixed(2) + ' SAR';
    }

    function classifyCategory(item) {
        const cat = String(item.category_name_en || item.category_name || '').toLowerCase();
        if (cat.includes('bakery') || cat.includes('dessert') || cat.includes('pastry')) {
            return 'bakery';
        }
        return 'drinks';
    }

    function buildEntriesFromMenu(menuItems) {
        const list = [];
        usedLetters = new Set();
        const codeMap = Core ? Core.CODE_MENU_MAP : {};

        for (const [code, spec] of Object.entries(codeMap)) {
            const matched = Core ? Core.resolveItemFromCatalog(spec, menuItems, []) : null;
            const name = matched ? (matched.name_en || matched.name) : spec.name;
            const price = matched ? Number(matched.price || 0) : null;
            const category = matched ? classifyCategory(matched) : (code.startsWith('C') && code !== 'CO' && code !== 'CA' && code !== 'CD' ? 'bakery' : 'drinks');

            list.push({
                code,
                l1: code[0],
                l2: code[1],
                name,
                price,
                category,
                item: matched,
            });
            usedLetters.add(code[0]);
            usedLetters.add(code[1]);
        }

        // Sort by 1st letter, then 2nd letter (matches how customers sign)
        list.sort((a, b) => a.code.localeCompare(b.code));
        menuEntries = list;
    }

    function renderTileHtml(letter, sizeClass, extraAttrs) {
        const src = escapeHtml(thumbUrl(letter));
        const alt = `ASL sign for the letter ${letter}`;
        return `<button type="button" class="asl-sign-tile ${sizeClass || ''}" data-asl-letter="${letter}" ${extraAttrs || ''} aria-label="${alt}">
            <img src="${src}" alt="${alt}" loading="lazy" decoding="async" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
            <span class="asl-tile-fallback" style="display:none;" aria-hidden="true">${letter}</span>
            <span class="asl-tile-letter-badge" aria-hidden="true">${letter}</span>
        </button>`;
    }

    function renderGuideInto(container) {
        if (!container) return;

        const tabItemsActive = activeTab === 'items' ? 'active' : '';
        const tabAlphaActive = activeTab === 'alphabet' ? 'active' : '';
        const tabWordsActive = activeTab === 'words' ? 'active' : '';

        let bodyHtml = '';
        if (activeTab === 'items') {
            bodyHtml = renderItemsTab();
        } else if (activeTab === 'alphabet') {
            bodyHtml = renderAlphabetTab();
        } else {
            bodyHtml = renderWordsTab();
        }

        container.innerHTML = `
            <div class="asl-guide-header">
                <h2 class="font-display" style="font-size:1.12rem;font-weight:700;color:var(--color-secondary);margin:0;">
                    ASL Sign Guide
                </h2>
                <div class="asl-guide-tabs" role="tablist" aria-label="Sign guide views">
                    <button type="button" role="tab" aria-selected="${activeTab === 'items'}" class="asl-guide-tab ${tabItemsActive}" data-guide-tab="items">Items</button>
                    <button type="button" role="tab" aria-selected="${activeTab === 'alphabet'}" class="asl-guide-tab ${tabAlphaActive}" data-guide-tab="alphabet">Alphabet</button>
                    <button type="button" role="tab" aria-selected="${activeTab === 'words'}" class="asl-guide-tab ${tabWordsActive}" data-guide-tab="words">Words</button>
                </div>
            </div>
            <div class="asl-guide-body-wrap">
                ${bodyHtml}
            </div>
            <div class="asl-guide-attrib">
                Sign images: Synthetic ASL Alphabet
            </div>
        `;

        bindGuideContainerEvents(container);
    }

    function renderItemsTab() {
        const q = searchQuery.trim().toLowerCase();
        const filtered = menuEntries.filter((e) => {
            if (activeCat !== 'all' && e.category !== activeCat) return false;
            if (!q) return true;
            return (
                e.name.toLowerCase().includes(q) ||
                e.code.toLowerCase().includes(q) ||
                e.l1.toLowerCase() === q ||
                e.l2.toLowerCase() === q
            );
        });

        // Group by 1st letter
        const groups = {};
        filtered.forEach((entry) => {
            if (!groups[entry.l1]) groups[entry.l1] = [];
            groups[entry.l1].push(entry);
        });

        let listHtml = '';
        if (filtered.length === 0) {
            listHtml = `<p style="text-align:center;color:var(--color-text-muted);font-size:0.86rem;padding:24px 8px;margin:0;">No matching items or codes.</p>`;
        } else {
            for (const [grpLetter, entries] of Object.entries(groups)) {
                const isGroupDimmed = activePrefixFilter && activePrefixFilter !== grpLetter;
                listHtml += `<div class="asl-letter-divider ${isGroupDimmed ? 'is-dimmed' : ''}">${grpLetter}</div>`;
                for (const entry of entries) {
                    const isRowDimmed = activePrefixFilter && entry.l1 !== activePrefixFilter;
                    const priceHtml = entry.price !== null
                        ? `<span class="tabular-nums" style="font-size:0.82rem;font-weight:800;color:var(--color-primary);white-space:nowrap;">${formatPrice(entry.price)}</span>`
                        : '';
                    listHtml += `
                        <div class="asl-item-row ${isRowDimmed ? 'is-dimmed' : ''}" data-row-code="${entry.code}" data-row-l1="${entry.l1}" aria-label="${escapeHtml(entry.name)}: ${entry.l1} then ${entry.l2}">
                            <div class="asl-item-tiles">
                                ${renderTileHtml(entry.l1, 'sm')}
                                <span class="asl-tile-plus" aria-hidden="true">+</span>
                                ${renderTileHtml(entry.l2, 'sm')}
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:700;font-size:0.88rem;color:var(--color-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    ${escapeHtml(entry.name)}
                                </div>
                                <div style="font-size:0.74rem;color:var(--color-text-muted);font-weight:700;">
                                    ${entry.l1} + ${entry.l2}
                                </div>
                            </div>
                            ${priceHtml}
                        </div>
                    `;
                }
            }
        }

        return `
            <div class="asl-guide-controls">
                <input type="search" class="asl-guide-search" data-guide-search value="${escapeHtml(searchQuery)}" placeholder="Find an item or a letter..." aria-label="Find an item or a letter">
                <div class="asl-guide-chips">
                    <button type="button" class="asl-guide-chip ${activeCat === 'all' ? 'active' : ''}" data-guide-cat="all">All</button>
                    <button type="button" class="asl-guide-chip ${activeCat === 'drinks' ? 'active' : ''}" data-guide-cat="drinks">Drinks</button>
                    <button type="button" class="asl-guide-chip ${activeCat === 'bakery' ? 'active' : ''}" data-guide-cat="bakery">Bakery</button>
                </div>
            </div>
            <div class="asl-guide-scroll">
                ${listHtml}
            </div>
        `;
    }

    function renderAlphabetTab() {
        const tiles = ALL_LETTERS.map((ch) => {
            const isUsed = usedLetters.has(ch);
            const cls = isUsed ? 'alpha-tile' : 'alpha-tile is-unused';
            return renderTileHtml(ch, cls);
        }).join('');

        return `
            <p style="font-size:0.78rem;color:var(--color-text-muted);margin:0 0 10px 0;">
                Highlighted letters are used in menu codes. Tap any sign to view details.
            </p>
            <div class="asl-alpha-grid">
                ${tiles}
            </div>
        `;
    }

    function renderWordsTab() {
        const renderCards = (arr) =>
            arr
                .map(
                    (w) => `
                    <div class="asl-word-card">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:3px;">
                            <strong style="font-size:0.9rem;color:var(--color-secondary);">${escapeHtml(w.word)}</strong>
                            <span style="font-size:0.68rem;font-weight:800;padding:2px 7px;border-radius:999px;background:var(--color-surface-subtle);color:var(--color-primary-dark);">${escapeHtml(w.role)}</span>
                        </div>
                        <div style="font-size:0.76rem;color:var(--color-text-muted);line-height:1.35;">${escapeHtml(w.desc)}</div>
                    </div>`
                )
                .join('');

        return `
            <div class="asl-guide-scroll">
                <div class="asl-letter-divider">Standalone Items</div>
                <div class="asl-words-grid">${renderCards(STANDALONE_WORDS)}</div>
                <div class="asl-letter-divider" style="margin-top:12px;">Modifiers &amp; Controls</div>
                <div class="asl-words-grid">${renderCards(MODIFIER_WORDS)}</div>
            </div>
        `;
    }

    function bindGuideContainerEvents(container) {
        container.querySelectorAll('[data-guide-tab]').forEach((btn) => {
            btn.addEventListener('click', () => {
                activeTab = btn.getAttribute('data-guide-tab') || 'items';
                rerenderAll();
            });
        });

        container.querySelectorAll('[data-guide-cat]').forEach((btn) => {
            btn.addEventListener('click', () => {
                activeCat = btn.getAttribute('data-guide-cat') || 'all';
                rerenderAll();
            });
        });

        const searchInp = container.querySelector('[data-guide-search]');
        if (searchInp) {
            searchInp.addEventListener('input', (e) => {
                searchQuery = e.target.value;
                const scroll = container.querySelector('.asl-guide-scroll');
                const pos = e.target.selectionStart;
                rerenderAll();
                const nextInp = container.querySelector('[data-guide-search]');
                if (nextInp) {
                    nextInp.focus();
                    try { nextInp.setSelectionRange(pos, pos); } catch (_) {}
                }
                if (scroll) scroll.scrollTop = 0;
            });
        }

        container.querySelectorAll('[data-asl-letter]').forEach((btn) => {
            btn.addEventListener('click', () => {
                openDetailModal(btn.getAttribute('data-asl-letter'), btn);
            });
        });
    }

    function rerenderAll() {
        renderGuideInto(rootEl);
        if (mobileSheetOverlay && mobileSheetOverlay.classList.contains('open')) {
            renderGuideInto(mobileSheetBody);
        }
    }

    // =========================================================================
    // Letter Detail Popover / Bottom Sheet
    // =========================================================================
    function ensureDetailOverlay() {
        let ov = document.getElementById('aslDetailOverlay');
        if (ov) return ov;
        ov = document.createElement('div');
        ov.id = 'aslDetailOverlay';
        ov.className = 'asl-detail-overlay';
        ov.innerHTML = `
            <div class="asl-detail-card" role="dialog" aria-modal="true" aria-labelledby="aslDetailTitle">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <h3 id="aslDetailTitle" class="font-display" style="font-size:1.5rem;font-weight:700;color:var(--color-secondary);margin:0;">Letter A</h3>
                        <span id="aslDetailMovesBadge" class="badge" style="display:none;background:var(--color-honey);color:var(--color-secondary);font-weight:800;">Moves in ASL</span>
                    </div>
                    <button type="button" id="aslDetailClose" class="btn btn-outline btn-sm" style="min-width:44px;min-height:44px;padding:0;" aria-label="Close letter detail">&times;</button>
                </div>

                <div class="asl-detail-img-wrap">
                    <img id="aslDetailImg" src="" alt="" onerror="this.style.display='none';document.getElementById('aslDetailFallback').style.display='flex';">
                    <div id="aslDetailFallback" style="display:none;width:100%;height:100%;align-items:center;justify-content:center;font-size:4rem;font-weight:800;color:var(--color-primary);">A</div>
                </div>

                <p id="aslDetailMovesNote" style="display:none;font-size:0.82rem;color:var(--color-primary-dark);background:var(--color-primary-light);padding:8px 12px;border-radius:10px;margin:10px 0 0 0;"></p>

                <div id="aslDetailUsedIn" style="margin-top:12px;font-size:0.86rem;color:var(--color-text-muted);line-height:1.5;"></div>

                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px;padding-top:12px;border-top:1px solid var(--color-border-subtle);">
                    <button type="button" id="aslDetailPrev" class="btn btn-outline btn-sm">&larr; Previous</button>
                    <span id="aslDetailCounter" class="tabular-nums" style="font-size:0.8rem;color:var(--color-text-subtle);font-weight:700;">1 / 26</span>
                    <button type="button" id="aslDetailNext" class="btn btn-outline btn-sm">Next &rarr;</button>
                </div>
            </div>
        `;
        document.body.appendChild(ov);

        ov.addEventListener('click', (e) => {
            if (e.target === ov) closeDetailModal();
        });
        ov.querySelector('#aslDetailClose').addEventListener('click', closeDetailModal);
        ov.querySelector('#aslDetailPrev').addEventListener('click', () => stepDetail(-1));
        ov.querySelector('#aslDetailNext').addEventListener('click', () => stepDetail(1));

        document.addEventListener('keydown', (e) => {
            if (!ov.classList.contains('open')) return;
            if (e.key === 'Escape') closeDetailModal();
            else if (e.key === 'ArrowLeft') stepDetail(-1);
            else if (e.key === 'ArrowRight') stepDetail(1);
        });

        return ov;
    }

    function openDetailModal(letter, triggerEl) {
        const ch = String(letter || 'A').toUpperCase();
        detailLetter = ch;
        lastFocusedEl = triggerEl || document.activeElement;

        const ov = ensureDetailOverlay();
        renderDetailContent(ov, ch);
        ov.classList.add('open');
        ov.querySelector('#aslDetailClose').focus();
    }

    function renderDetailContent(ov, ch) {
        const idx = ALL_LETTERS.indexOf(ch);
        ov.querySelector('#aslDetailTitle').textContent = `Letter ${ch}`;
        ov.querySelector('#aslDetailCounter').textContent = `${idx + 1} / 26`;

        const img = ov.querySelector('#aslDetailImg');
        const fb = ov.querySelector('#aslDetailFallback');
        img.style.display = 'block';
        fb.style.display = 'none';
        fb.textContent = ch;
        img.src = largeUrl(ch);
        img.alt = `ASL sign for the letter ${ch}`;

        const movesBadge = ov.querySelector('#aslDetailMovesBadge');
        const movesNote = ov.querySelector('#aslDetailMovesNote');
        if (MOVING_LETTERS.has(ch)) {
            movesBadge.style.display = 'inline-flex';
            movesNote.style.display = 'block';
            movesNote.textContent = ch === 'J'
                ? 'In ASL, J traces a small J curve with the pinky. The recognizer accepts the static pose shown above.'
                : 'In ASL, Z traces a Z shape with the index finger. The recognizer accepts the static pose shown above.';
        } else {
            movesBadge.style.display = 'none';
            movesNote.style.display = 'none';
        }

        const used = menuEntries.filter((e) => e.l1 === ch || e.l2 === ch);
        const usedEl = ov.querySelector('#aslDetailUsedIn');
        if (used.length === 0) {
            usedEl.innerHTML = `<span>Not currently used in a 2-letter menu code.</span>`;
        } else {
            const labels = used.map((u) => `<strong>${escapeHtml(u.name)}</strong> (${u.l1}&middot;${u.l2})`).join(', ');
            usedEl.innerHTML = `<span style="color:var(--color-secondary);font-weight:700;">Used in:</span> ${labels}`;
        }
    }

    function stepDetail(delta) {
        if (!detailLetter) return;
        const idx = ALL_LETTERS.indexOf(detailLetter);
        const nextIdx = (idx + delta + ALL_LETTERS.length) % ALL_LETTERS.length;
        detailLetter = ALL_LETTERS[nextIdx];
        const ov = ensureDetailOverlay();
        renderDetailContent(ov, detailLetter);
    }

    function closeDetailModal() {
        const ov = document.getElementById('aslDetailOverlay');
        if (ov) ov.classList.remove('open');
        if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
            lastFocusedEl.focus();
        }
    }

    // =========================================================================
    // Mobile Full-Height Bottom Sheet
    // =========================================================================
    function setupMobileSheet() {
        if (mobileOpenBtn && mobileSheetOverlay) {
            mobileOpenBtn.addEventListener('click', () => {
                lastFocusedEl = mobileOpenBtn;
                renderGuideInto(mobileSheetBody);
                mobileSheetOverlay.classList.add('open');
                document.body.style.overflow = 'hidden';
                if (mobileSheetClose) mobileSheetClose.focus();
            });
        }
        function closeSheet() {
            if (mobileSheetOverlay) mobileSheetOverlay.classList.remove('open');
            document.body.style.overflow = '';
            if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
                lastFocusedEl.focus();
            }
        }
        if (mobileSheetClose) mobileSheetClose.addEventListener('click', closeSheet);
        if (mobileSheetOverlay) {
            mobileSheetOverlay.addEventListener('click', (e) => {
                if (e.target === mobileSheetOverlay) closeSheet();
            });
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && mobileSheetOverlay && mobileSheetOverlay.classList.contains('open')) {
                closeSheet();
            }
        });
    }

    // =========================================================================
    // Live Recognition Sync (Tile Pulse + Dim Non-Matching Rows)
    // =========================================================================
    function setupLiveSync() {
        window.addEventListener('bunabet:asl-event', (e) => {
            const detail = e.detail || {};
            if (detail.event === 'letter1_committed' && detail.letter) {
                activePrefixFilter = detail.letter;
                rerenderAll();
                pulseLetterTiles(detail.letter);
            } else if (detail.event === 'matched' && detail.letter2) {
                pulseLetterTiles(detail.letter2);
            } else if (
                detail.event === 'clear' ||
                detail.event === 'timeout' ||
                detail.event === 'undo' ||
                detail.event === 'added_complete'
            ) {
                activePrefixFilter = detail.letter1 || null;
                rerenderAll();
            }
        });
    }

    function pulseLetterTiles(letter) {
        document.querySelectorAll(`.asl-sign-tile[data-asl-letter="${letter}"]`).forEach((tile) => {
            tile.classList.remove('tile-live-pulse');
            void tile.offsetWidth;
            tile.classList.add('tile-live-pulse');
        });
    }

    function preloadThumbnailsOnIdle() {
        const work = () => {
            ALL_LETTERS.forEach((ch) => {
                const img = new Image();
                img.src = thumbUrl(ch);
            });
        };
        if (typeof requestIdleCallback === 'function') {
            requestIdleCallback(work, { timeout: 2500 });
        } else {
            setTimeout(work, 1200);
        }
    }

    async function init() {
        setupMobileSheet();
        setupLiveSync();

        try {
            const [mRes, menuRes] = await Promise.all([
                fetch(BASE + 'public/images/asl/manifest.json').catch(() => null),
                fetch(cfg.menuApiUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(() => null),
            ]);
            if (mRes && mRes.ok) manifest = await mRes.json();
            let items = [];
            if (menuRes && menuRes.ok) {
                const mj = await menuRes.json();
                items = Array.isArray(mj.data) ? mj.data : (Array.isArray(mj) ? mj : []);
            }
            buildEntriesFromMenu(items);
        } catch (err) {
            console.warn('ASL guide init fallback:', err);
            buildEntriesFromMenu([]);
        }

        rerenderAll();
        preloadThumbnailsOnIdle();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
