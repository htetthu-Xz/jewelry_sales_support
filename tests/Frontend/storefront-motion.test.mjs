import test from 'node:test';
import assert from 'node:assert/strict';
import {arrangement, coastScroll} from '../../resources/js/storefront/motion.js';
test('entry starts at the original hero and brings jade to the centre first', () => {
    assert.equal(arrangement(0).enter, 0);
    const state = arrangement(.31);
    assert.equal(state.focus, 0);
    assert.equal(state.rings[0][0], 50);
    assert.equal(state.silver, 0);
});
test('silver takes centre and jade remains lit on the left', () => {
    const state = arrangement(.64);
    assert.equal(state.focus, 1);
    assert.equal(state.rings[1][0], 50);
    assert.equal(state.rings[0][0], 24);
    assert.ok(state.rings[0][4] > 0);
    assert.equal(state.gold, 0);
});
test('gold takes centre, with both previous rings still visible', () => {
    const state = arrangement(1);
    assert.equal(state.focus, 2);
    assert.deepEqual(state.rings.map(ring => ring[0]), [24, 76, 50]);
    assert.ok(state.rings.every(ring => ring[4] > 0));
});
test('scroll reversal is deterministic and clamps out-of-range progress', () => {
    const first = arrangement(.41);
    arrangement(1);
    assert.deepEqual(arrangement(.41), first);
    assert.deepEqual(arrangement(-1), arrangement(0));
    assert.deepEqual(arrangement(2), arrangement(1));
});

test('a wheel gesture starts gently and the artwork keeps moving after input stops', () => {
    let p = { position: 0, velocity: 0 };
    p = coastScroll(p.position, p.velocity, .17, 16);
    assert.ok(p.position > 0 && p.position < .006);
    for (let i = 0; i < 9; i++) p = coastScroll(p.position, p.velocity, .17, 16);
    const afterInput = p.position;
    for (let i = 0; i < 12; i++) p = coastScroll(p.position, p.velocity, .17, 16);
    assert.ok(p.position > afterInput + .02);
    assert.ok(p.position < .17);
    for (let i = 0; i < 120; i++) p = coastScroll(p.position, p.velocity, .17, 16);
    assert.deepEqual(p, { position: .17, velocity: 0 });
});
test('reversal carries velocity briefly, then eases to the prior point', () => {
    const first = coastScroll(.13, .00065, 0, 8);
    assert.ok(first.position > .13);
    let p = first;
    for (let i = 0; i < 120; i++) p = coastScroll(p.position, p.velocity, 0, 16);
    assert.deepEqual(p, { position: 0, velocity: 0 });
});