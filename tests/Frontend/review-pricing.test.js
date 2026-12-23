import assert from 'node:assert/strict';
import test from 'node:test';
import { checkoutLines, reviewPiece, reviewTotals } from '../../resources/js/sales/reviewPricing.js';

const item = {
    weight: { kyattha: 1, pae: 2, yway: '0.00' },
    wastage: { pae: 0, yway: '4.00' },
    workmanship: 600000,
};
const shop = { source: 'shop', amount: 10500000 };
const fallback = { source: 'setlive', amount: 9920000 };

test('approved demo prices, exact unit conversion and one receipt discount', () => {
    const a = reviewPiece(item, shop);
    const b = reviewPiece({ weight: { kyattha: 0, pae: 2, yway: '0.00' },
        wastage: { pae: 0, yway: '2.00' }, workmanship: 50000 }, fallback);
    assert.deepEqual([a.gold, a.wastage, a.total, b.total], [11812500n, 328125n, 12740625n, 1445000n]);
    assert.equal(b.rate.source, 'setlive');
    assert.deepEqual(reviewTotals([a, b], '၁၀၀၀၀၀'), {
        subtotal: 14185625n, discount: 100000n, error: null, due: 14085625n,
    });
});

test('each component is rounded half-up before summing', () => {
    const half = { kyattha: 0, pae: 0, yway: '0.01' };
    const piece = { ...item, weight: half, wastage: half, workmanship: 0 };
    const price = reviewPiece(piece, { amount: 6400 });
    assert.deepEqual([price.gold, price.wastage, price.total], [1n, 1n, 2n]);
    assert.equal(reviewPiece(piece, { amount: 6399 }).total, 0n);
});

test('charges must be set, explicit zero is accepted, and no missing rate is priced', () => {
    assert.equal(reviewPiece({ ...item, wastage: null }, shop), null);
    assert.equal(reviewPiece({ ...item, workmanship: null }, shop), null);
    assert.equal(reviewPiece(item, { amount: null }), null);
    assert.equal(reviewPiece({ ...item, wastage: { pae: 0, yway: 0 }, workmanship: 0 }, shop).total, 11812500n);
});

test('invalid or excessive discounts never display an amount due', () => {
    const items = [{ total: 100n }];
    assert.equal(reviewTotals(items, '').due, 100n);
    assert.equal(reviewTotals(items, '99').due, 1n);
    assert.equal(reviewTotals(items, '100').due, null);
    assert.equal(reviewTotals(items, '100').error, 'sale.reviewPositiveDue');
    assert.equal(reviewTotals([{ total: 0n }], '').error, 'sale.reviewPositiveDue');
    assert.equal(reviewTotals(items, '101').error, 'sale.reviewDiscountTooHigh');
    for (const discount of ['-1', '2.5', '1e2', 'a', '1'.repeat(31)]) {
        assert.equal(reviewTotals(items, discount).due, null);
    }
});

test('checkout payload uses original wastage weight, not the display value in MMK', () => {
    const draft = { ...item, code: 'JSS-0123456789AB', grade: { id: 1 } };
    const priced = reviewPiece(draft, shop);
    assert.equal(priced.wastage, 328125n);
    assert.deepEqual(checkoutLines([priced]), [{
        code: draft.code, grade: 1, gross: '14400', wastage: '400', workmanship: '600000',
        rate: '10500000', source: 'shop',
    }]);
    assert.doesNotThrow(() => JSON.stringify(checkoutLines([priced])));
    const zero = reviewPiece({ ...draft, wastage: { pae: 0, yway: 0 } }, shop);
    assert.equal(checkoutLines([zero])[0].wastage, '0');
});

test('large legal weights do not lose integer precision', () => {
    const price = reviewPiece({ ...item, weight: { kyattha: 9999999999, pae: 0, yway: 0 },
        wastage: { pae: 0, yway: 0 }, workmanship: 0 }, { amount: 999999999 });
    assert.equal(price.total, 9999999999n * 999999999n);
});

test('stone-set review uses net weight and a separate fixed gemstone subtotal', () => {
    const piece = {
        ...item, code: 'JSS-DE0000000001', grade: { id: 1 }, piece_type: 'stone_set', net: { kyattha: 0, pae: 5, yway: '0.00' },
        wastage: { pae: 0, yway: '2.00' }, workmanship: 100000,
        gemstones: [{ type: 'jade', quantity: 1, value: 600000 }, { type: 'diamond', quantity: 2, value: 50000 }],
    };
    const reviewed = reviewPiece(piece, { amount: 10400000 });
    assert.deepEqual([reviewed.gold, reviewed.gemstoneValue, reviewed.wastage, reviewed.total],
        [3250000n, 650000n, 162500n, 4162500n]);
    assert.equal(reviewTotals([reviewed], '62500').due, 4100000n);
    assert.equal(reviewTotals([reviewed, reviewPiece(item, shop)], '62500').due, 16840625n);
    assert.equal(reviewPiece(piece, shop).gemstoneValue, 650000n);
    assert.deepEqual(checkoutLines([reviewed])[0].composition, { net: '4000', gemstones: piece.gemstones });
});

test('unknown net weight or gemstone value cannot be reviewed; zero price is allowed', () => {
    const piece = { ...item, piece_type: 'stone_set', net: item.weight, gemstones: [{ value: 0 }] };
    assert.equal(reviewPiece({...piece, net: null}, shop), null);
    assert.equal(reviewPiece({...piece, net: {kyattha: 2, pae: 0, yway: 0}}, shop), null);
    assert.equal(reviewPiece({...piece, gemstones: [{value: null}]}, shop), null);
    assert.equal(reviewPiece({...piece, gemstones: []}, shop), null);
    assert.equal(reviewPiece(piece, shop).gemstoneValue, 0n);
});
