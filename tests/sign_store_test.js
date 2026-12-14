/**
 * Unit tests for buna bet SignStateMachine & CartStore (Section 4 & 7)
 * Run with: node tests/sign_store_test.js
 */
'use strict';

const assert = require('assert');
const Core = require('../public/js/sign-store.js');

const SAMPLE_CATALOG = [
    { id: 1, name_en: 'V60 Ethiopia', price: 14, is_available: 1, image: 'public/images/menu/v60.jpg', options: [] },
    { id: 2, name_en: 'V60 El Salvador', price: 14, is_available: 1, image: 'public/images/menu/v60.jpg', options: [] },
    { id: 3, name_en: 'V60 Yemen', price: 15, is_available: 1, image: 'public/images/menu/v60.jpg', options: [] },
    { id: 4, name_en: 'Flat White', price: 13, is_available: 1, image: 'public/images/menu/flat-white.jpg', options: [] },
    { id: 5, name_en: 'Latte', price: 15, is_available: 1, image: 'public/images/menu/latte.jpg', options: [] },
    { id: 6, name_en: 'Iced Latte', price: 15, is_available: 1, image: 'public/images/menu/iced-latte.jpg', options: [] },
    { id: 7, name_en: 'Cinnabon Chocolate', price: 16, is_available: 1, image: 'public/images/menu/cinnabon-chocolate.jpg', options: [] },
    { id: 8, name_en: 'Water', price: 1, is_available: 1, image: 'public/images/menu/water.jpg', options: [] },
];

// 1. Prefix filtering (V -> 3 V60 items; F -> Flat White)
const vList = Core.getCandidatesByPrefix('V', SAMPLE_CATALOG);
assert.strictEqual(vList.length, 3, 'Expected 3 V60 items starting with V');
const fList = Core.getCandidatesByPrefix('F', SAMPLE_CATALOG);
assert.strictEqual(fList.length, 1, 'Expected 1 item starting with F (Flat White)');
assert.strictEqual(fList[0].code, 'FW');

// 2. State machine: F -> W matches Flat White
const sm = Core.createSignStateMachine({ catalog: SAMPLE_CATALOG });
const r1 = sm.commitLetter('F');
assert.strictEqual(r1.status, 'letter1');
assert.strictEqual(sm.snapshot().state, 'letter1Committed');
assert.strictEqual(sm.snapshot().candidates.length, 1);

// 3. No-match on 2nd letter keeps letter 1 for retry
const bad = sm.commitLetter('Z');
assert.strictEqual(bad.status, 'no_match');
assert.strictEqual(bad.keptLetter1, true);
assert.strictEqual(sm.snapshot().letter1, 'F', 'Letter 1 must remain F after bad 2nd letter');

// Retry with W -> matched!
const r2 = sm.commitLetter('W');
assert.strictEqual(r2.status, 'matched');
assert.strictEqual(r2.candidate.item.name_en, 'Flat White');
sm.finishAdding();
assert.strictEqual(sm.snapshot().state, 'idle');

// 4. Modifiers apply to next item (cold + L + A -> Iced Latte) then clear
sm.commitWord('cold');
assert.deepStrictEqual(sm.snapshot().modifiers, ['cold']);
sm.commitLetter('L');
const icedRes = sm.commitLetter('A');
assert.strictEqual(icedRes.status, 'matched');
assert.strictEqual(icedRes.candidate.item.name_en, 'Iced Latte');
sm.finishAdding();
assert.deepStrictEqual(sm.snapshot().modifiers, [], 'Modifiers must clear after item added');

// 5. Standalone word (water) skips letter strip
const wRes = sm.commitWord('water');
assert.strictEqual(wRes.status, 'matched');
assert.strictEqual(wRes.candidate.item.name_en, 'Water');
sm.finishAdding();

// 6. Timeout resets letter 1 cleanly
sm.commitLetter('V');
assert.strictEqual(sm.snapshot().state, 'letter1Committed');
assert.strictEqual(sm.timeoutReset(), true);
assert.strictEqual(sm.snapshot().state, 'idle');
assert.strictEqual(sm.snapshot().letter1, null);

// 7. Manual card tap jumps to matched
sm.commitLetter('V');
const man = sm.manualSelect('VY');
assert.strictEqual(man.status, 'matched');
assert.strictEqual(man.candidate.item.name_en, 'V60 Yemen');
sm.finishAdding();

// 8. Undo removes letter 1
sm.commitLetter('V');
sm.undoLetter();
assert.strictEqual(sm.snapshot().letter1, null);
assert.strictEqual(sm.snapshot().state, 'idle');

// 9. CartStore optimistic add, duplicate merging, server sync, rollback
const store = Core.createCartStore({ items: [] });
let notifyCount = 0;
store.subscribe(() => { notifyCount++; });

const prev1 = store.optimisticAdd({ item_id: 4, name_en: 'Flat White', price: 13, quantity: 1, notes: '' });
assert.strictEqual(store.getState().count, 1);
assert.strictEqual(store.getState().total, 13);
assert.strictEqual(store.getState().is_empty, false);

// Adding same item twice merges quantity instead of duplicating row
store.optimisticAdd({ item_id: 4, name_en: 'Flat White', price: 13, quantity: 1, notes: '' });
assert.strictEqual(store.getState().items.length, 1, 'Duplicate item must merge into existing row');
assert.strictEqual(store.getState().count, 2);
assert.strictEqual(store.getState().total, 26);

// Rollback restores previous state
store.rollback(prev1);
assert.strictEqual(store.getState().count, 0);
assert.strictEqual(store.getState().is_empty, true);
assert.ok(notifyCount >= 3);

// Server sync handles direct { items, count, total } (CartController::add actual response!)
store.setFromServer({ items: [{ unique_key: 'k1', item_id: 4, name: 'Flat White', unit_price: 13, quantity: 1 }], count: 1, total: 13 });
assert.strictEqual(store.getState().count, 1);
assert.strictEqual(store.getState().total, 13);

console.log('ALL 9 SIGN STORE & STATE MACHINE UNIT TESTS PASSED!');
