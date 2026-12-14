/**
 * buna bet (CafeSign) - Pure CartStore & SignStateMachine
 * Zero DOM access in core logic so it can be unit-tested directly in Node.js
 * and consumed by public/js/recognition.js in the browser.
 */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.BunaSignCore = factory();
    }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';

    const DEFAULT_CONFIG = {
        holdDurationMs: 700,
        commitCooldownMs: 550,
        letter1TimeoutMs: 6000,
        matchConfirmBeatMs: 400,
        undoWindowMs: 5000,
    };

    const PENDING_MODIFIERS = new Set([
        'hot', 'cold', 'chocolate', 'coffee', 'tea',
        'vanilla', 'sweet', 'more', 'less', 'ice', 'small', 'big',
    ]);

    const CODE_MENU_MAP = {
        VE: { name: 'V60 Ethiopia', supportsTemp: true },
        VS: { name: 'V60 El Salvador', supportsTemp: true },
        VY: { name: 'V60 Yemen', supportsTemp: true },
        ES: { name: 'Espresso Brazil', aliases: ['Espresso El Salvador'], supportsTemp: false },
        EH: { name: 'Espresso Hamid Ananadosh', supportsTemp: false },
        AM: { name: 'Americano', aliases: ['Americano Coffee'], supportsTemp: true },
        AL: { name: 'Alfredo', supportsTemp: false },
        CO: { name: 'Cortado', supportsTemp: false },
        FW: { name: 'Flat White', supportsTemp: false },
        CA: { name: 'Cappuccino', supportsTemp: false },
        LA: { name: 'Latte', coldName: 'Iced Latte', supportsTemp: true },
        SL: { name: 'Spanish Latte', coldName: 'Iced Spanish Latte', supportsTemp: true },
        CD: { name: 'Coffee of the Day', supportsTemp: true },
        MA: { name: 'Matcha', supportsTemp: true },
        HB: { name: 'Hibiscus', supportsTemp: false },
        WA: { name: 'Water', supportsTemp: false },
        CC: { name: 'Cinnabon Classic', supportsTemp: false },
        CE: { name: 'Cinnabon Ensaimada', supportsTemp: false },
        CP: { name: 'Cinnabon Pecan', supportsTemp: false },
        CZ: { name: 'Cinnabon Zaatar', supportsTemp: false },
        CH: { name: 'Cinnabon Chocolate', supportsTemp: false },
        CK: { name: 'Coconut Cake', supportsTemp: false },
        KO: { name: 'Cookies', aliases: ['Belgian Chocolate Cookie'], supportsTemp: false },
    };

    function resolveItemFromCatalog(spec, catalog, modifiers) {
        if (!Array.isArray(catalog) || catalog.length === 0 || !spec) return null;
        const mods = Array.isArray(modifiers) ? modifiers : [];
        const hasCold = mods.includes('cold') || mods.includes('ice');
        const candidates = [];

        if (hasCold && spec.coldName) candidates.push(spec.coldName);
        candidates.push(spec.name);
        if (Array.isArray(spec.aliases)) candidates.push(...spec.aliases);

        for (const target of candidates) {
            const lower = String(target).toLowerCase();
            const exact = catalog.find(
                (it) => Number(it.is_available) === 1 && String(it.name_en || it.name || '').toLowerCase() === lower
            );
            if (exact) return exact;
        }
        for (const target of candidates) {
            const lower = String(target).toLowerCase();
            const partial = catalog.find(
                (it) => Number(it.is_available) === 1 && String(it.name_en || it.name || '').toLowerCase().includes(lower)
            );
            if (partial) return partial;
        }
        return null;
    }

    function getCandidatesByPrefix(letter, catalog, codeMap, modifiers) {
        const prefix = String(letter || '').trim().toUpperCase();
        if (!prefix || prefix.length !== 1) return [];
        const map = codeMap || CODE_MENU_MAP;
        const results = [];

        for (const [code, spec] of Object.entries(map)) {
            if (!code.startsWith(prefix)) continue;
            const item = resolveItemFromCatalog(spec, catalog, modifiers);
            if (item) {
                results.push({
                    code,
                    firstLetter: code[0],
                    secondLetter: code[1],
                    spec,
                    item,
                });
            }
        }
        return results;
    }

    /**
     * Pure CartStore: single source of truth with optimistic updates,
     * duplicate-item quantity merging, rollback, and subscribe/notify.
     */
    function createCartStore(initialCart) {
        let state = normalizeCart(initialCart);
        const listeners = new Set();

        function normalizeCart(raw) {
            const items = Array.isArray(raw && raw.items)
                ? raw.items.map((it) => Object.assign({}, it))
                : [];
            return recompute({ items });
        }

        function recompute(cartObj) {
            let count = 0;
            let total = 0;
            const items = cartObj.items.map((it) => {
                const qty = Math.max(1, Number(it.quantity || 1));
                const unitPrice = Number(it.unit_price != null ? it.unit_price : (it.base_price != null ? it.base_price : it.price || 0));
                const lineTotal = Number((unitPrice * qty).toFixed(2));
                count += qty;
                total += lineTotal;
                return Object.assign({}, it, {
                    quantity: qty,
                    unit_price: unitPrice,
                    line_total: lineTotal,
                });
            });
            return {
                items,
                count,
                total: Number(total.toFixed(2)),
                is_empty: items.length === 0,
            };
        }

        function notify(meta) {
            const snap = getState();
            listeners.forEach((fn) => {
                try { fn(snap, meta || {}); } catch (_) {}
            });
        }

        function getState() {
            return {
                items: state.items.map((it) => Object.assign({}, it)),
                count: state.count,
                total: state.total,
                is_empty: state.is_empty,
            };
        }

        function subscribe(fn) {
            listeners.add(fn);
            return () => listeners.delete(fn);
        }

        function setFromServer(serverCart, meta) {
            const payload = (serverCart && serverCart.cart) ? serverCart.cart : serverCart;
            if (!payload || !Array.isArray(payload.items)) return getState();
            state = normalizeCart(payload);
            notify(Object.assign({ type: 'sync' }, meta));
            return getState();
        }

        function optimisticAdd(itemSpec) {
            const prev = getState();
            const key = itemSpec.unique_key || `opt_${itemSpec.item_id}_${(itemSpec.notes || '').trim()}`;
            const existingIdx = state.items.findIndex(
                (it) =>
                    it.unique_key === key ||
                    (Number(it.item_id) === Number(itemSpec.item_id) && String(it.notes || '') === String(itemSpec.notes || ''))
            );

            const nextItems = state.items.map((it) => Object.assign({}, it));
            if (existingIdx >= 0) {
                nextItems[existingIdx].quantity = Number(nextItems[existingIdx].quantity || 1) + Number(itemSpec.quantity || 1);
            } else {
                nextItems.push({
                    unique_key: key,
                    item_id: Number(itemSpec.item_id),
                    name: itemSpec.name || itemSpec.name_en || 'Item',
                    name_en: itemSpec.name_en || itemSpec.name || 'Item',
                    image: itemSpec.image || '',
                    unit_price: Number(itemSpec.unit_price || itemSpec.price || 0),
                    quantity: Number(itemSpec.quantity || 1),
                    options: Array.isArray(itemSpec.options) ? itemSpec.options : [],
                    notes: itemSpec.notes || '',
                });
            }

            state = recompute({ items: nextItems });
            notify({ type: 'optimistic_add', item_id: Number(itemSpec.item_id) });
            return prev;
        }

        function rollback(prevSnapshot) {
            state = normalizeCart(prevSnapshot);
            notify({ type: 'rollback' });
        }

        return {
            getState,
            subscribe,
            setFromServer,
            optimisticAdd,
            rollback,
        };
    }

    /**
     * Pure SignStateMachine:
     * idle -> scanning -> holding -> letter1Committed -> holding2 -> matched -> adding -> idle
     */
    function createSignStateMachine(options) {
        const opts = Object.assign({}, DEFAULT_CONFIG, options || {});
        const codeMap = opts.codeMap || CODE_MENU_MAP;
        let catalog = Array.isArray(opts.catalog) ? opts.catalog : [];

        let state = 'idle';
        let letter1 = null;
        let letter2 = null;
        let modifiers = [];
        let candidates = [];
        let matchedCandidate = null;
        let lastError = null;

        const listeners = new Set();

        function snapshot() {
            return {
                state,
                letter1,
                letter2,
                modifiers: modifiers.slice(),
                candidates: candidates.slice(),
                matchedCandidate,
                lastError,
            };
        }

        function emit(eventName, payload) {
            const snap = snapshot();
            listeners.forEach((fn) => {
                try { fn(snap, eventName, payload); } catch (_) {}
            });
        }

        function setCatalog(items) {
            catalog = Array.isArray(items) ? items : [];
            if (letter1) {
                candidates = getCandidatesByPrefix(letter1, catalog, codeMap, modifiers);
            }
        }

        function setState(next, eventName, payload) {
            state = next;
            emit(eventName || next, payload);
        }

        function addModifier(rawWord) {
            const w = String(rawWord || '').trim().toLowerCase();
            if (!PENDING_MODIFIERS.has(w)) return false;
            if (!modifiers.includes(w)) {
                modifiers.push(w);
            }
            if (letter1) {
                candidates = getCandidatesByPrefix(letter1, catalog, codeMap, modifiers);
            }
            emit('modifier_added', { modifier: w });
            return true;
        }

        function removeModifier(rawWord) {
            const w = String(rawWord || '').trim().toLowerCase();
            modifiers = modifiers.filter((m) => m !== w);
            if (letter1) {
                candidates = getCandidatesByPrefix(letter1, catalog, codeMap, modifiers);
            }
            emit('modifier_removed', { modifier: w });
        }

        function commitLetter(rawLetter) {
            const letter = String(rawLetter || '').trim().toUpperCase();
            if (!letter || letter.length !== 1) return { status: 'ignored' };
            lastError = null;

            // Special word + letter combos
            if (letter === 'C' && modifiers.includes('chocolate')) {
                modifiers = modifiers.filter((m) => m !== 'chocolate');
                const spec = codeMap.CH;
                const item = resolveItemFromCatalog(spec, catalog, modifiers);
                if (item) {
                    return matchDirect({ code: 'CH', firstLetter: 'C', secondLetter: 'H', spec, item }, 'chocolate + C');
                }
            }
            if ((letter === 'C' || letter === 'D') && modifiers.includes('coffee')) {
                modifiers = modifiers.filter((m) => m !== 'coffee');
                const spec = codeMap.CD;
                const item = resolveItemFromCatalog(spec, catalog, modifiers);
                if (item) {
                    return matchDirect({ code: 'CD', firstLetter: 'C', secondLetter: 'D', spec, item }, `coffee + ${letter}`);
                }
            }

            if (!letter1) {
                const list = getCandidatesByPrefix(letter, catalog, codeMap, modifiers);
                if (list.length === 0) {
                    lastError = `No menu item starts with "${letter}".`;
                    emit('no_match', { code: letter, keptLetter1: false });
                    return { status: 'no_match', code: letter };
                }
                letter1 = letter;
                letter2 = null;
                candidates = list;
                matchedCandidate = null;
                setState('letter1Committed', 'letter1_committed', { letter: letter1, candidates: list });
                return { status: 'letter1', letter: letter1, candidates: list };
            }

            // Second letter committed
            const code = letter1 + letter;
            const match = candidates.find((c) => c.code === code) || null;
            if (!match) {
                // Keep letter1 so user can retry!
                lastError = `No item with code "${code}". Try another second letter.`;
                emit('no_match', { code, keptLetter1: true, letter1 });
                return { status: 'no_match', code, keptLetter1: true };
            }

            letter2 = letter;
            matchedCandidate = match;
            setState('matched', 'matched', { candidate: match, source: `code: ${code}` });
            return { status: 'matched', candidate: match };
        }

        function commitWord(rawWord) {
            const w = String(rawWord || '').trim().toLowerCase();
            if (!w) return { status: 'ignored' };
            lastError = null;

            if (w === 'no') {
                return undoLetter();
            }

            if (w === 'chocolate' && letter1 === 'C') {
                const spec = codeMap.CH;
                const item = resolveItemFromCatalog(spec, catalog, modifiers);
                if (item) {
                    return matchDirect({ code: 'CH', firstLetter: 'C', secondLetter: 'H', spec, item }, 'C + chocolate');
                }
            }

            if (PENDING_MODIFIERS.has(w)) {
                addModifier(w);
                return { status: 'modifier', modifier: w };
            }

            if (w === 'water') {
                const item = resolveItemFromCatalog(codeMap.WA, catalog, modifiers);
                if (item) return matchDirect({ code: 'WA', firstLetter: 'W', secondLetter: 'A', spec: codeMap.WA, item }, 'word: water');
            }
            if (w === 'cookie') {
                const item = resolveItemFromCatalog(codeMap.KO, catalog, modifiers);
                if (item) return matchDirect({ code: 'KO', firstLetter: 'K', secondLetter: 'O', spec: codeMap.KO, item }, 'word: cookie');
            }
            if (w === 'cake' && modifiers.length === 0) {
                const item = resolveItemFromCatalog(codeMap.CK, catalog, modifiers);
                if (item) return matchDirect({ code: 'CK', firstLetter: 'C', secondLetter: 'K', spec: codeMap.CK, item }, 'word: cake');
            }

            return { status: 'ignored', word: w };
        }

        function matchDirect(candidate, source) {
            letter1 = candidate.firstLetter;
            letter2 = candidate.secondLetter;
            candidates = [candidate];
            matchedCandidate = candidate;
            setState('matched', 'matched', { candidate, source });
            return { status: 'matched', candidate };
        }

        function manualSelect(code) {
            const upper = String(code || '').trim().toUpperCase();
            const found = candidates.find((c) => c.code === upper);
            if (found) {
                return matchDirect(found, 'manual');
            }
            const spec = codeMap[upper];
            const item = resolveItemFromCatalog(spec, catalog, modifiers);
            if (spec && item) {
                return matchDirect({ code: upper, firstLetter: upper[0], secondLetter: upper[1], spec, item }, 'manual');
            }
            return { status: 'no_match', code: upper };
        }

        function undoLetter() {
            lastError = null;
            if (letter2) {
                letter2 = null;
                matchedCandidate = null;
                setState('letter1Committed', 'undo');
                return { status: 'undone_letter2' };
            }
            if (letter1) {
                letter1 = null;
                candidates = [];
                matchedCandidate = null;
                setState('idle', 'undo');
                return { status: 'undone_letter1' };
            }
            if (modifiers.length > 0) {
                modifiers.pop();
                emit('modifier_removed');
                return { status: 'undone_modifier' };
            }
            return { status: 'nothing_to_undo' };
        }

        function timeoutReset() {
            if (state === 'letter1Committed' || state === 'holding2') {
                letter1 = null;
                letter2 = null;
                candidates = [];
                matchedCandidate = null;
                lastError = null;
                setState('idle', 'timeout');
                return true;
            }
            return false;
        }

        function clear(clearMods) {
            letter1 = null;
            letter2 = null;
            candidates = [];
            matchedCandidate = null;
            lastError = null;
            if (clearMods !== false) {
                modifiers = [];
            }
            setState('idle', 'clear');
        }

        function finishAdding() {
            letter1 = null;
            letter2 = null;
            candidates = [];
            matchedCandidate = null;
            modifiers = [];
            lastError = null;
            setState('idle', 'added_complete');
        }

        function subscribe(fn) {
            listeners.add(fn);
            return () => listeners.delete(fn);
        }

        return {
            config: opts,
            snapshot,
            setCatalog,
            setState,
            addModifier,
            removeModifier,
            commitLetter,
            commitWord,
            manualSelect,
            undoLetter,
            timeoutReset,
            clear,
            finishAdding,
            subscribe,
        };
    }

    return {
        DEFAULT_CONFIG,
        PENDING_MODIFIERS,
        CODE_MENU_MAP,
        resolveItemFromCatalog,
        getCandidatesByPrefix,
        createCartStore,
        createSignStateMachine,
    };
});
