import test from 'node:test';
import assert from 'node:assert/strict';
import { salesChart } from '../../resources/js/sales/dashboardChart.js';

const series = amounts => amounts.map((amount, i) => ({ date: '2030-04-0' + (i + 1), amount }));

test('seven zero days stay at the baseline with a nonzero chart scale', () => {
    const chart = salesChart(series(Array(7).fill('0')));
    assert.equal(chart.points.length, 7);
    assert.ok(chart.points.every(point => point.y === 216));
    assert.equal(chart.ticks[0].value, 0n);
    assert.ok(chart.ticks[4].value > 0n);
});

test('large exact persisted totals stay unchanged and produce finite plot coordinates', () => {
    const amounts = ['0', '3', '9007199254740993', '0', '0', '0', '7'];
    const chart = salesChart(series(amounts));
    assert.deepEqual(chart.points.map(point => point.amount), amounts);
    assert.ok(chart.points.every(point => Number.isFinite(point.y) && point.y >= 36 && point.y <= 216));
    assert.ok(chart.points[2].y < chart.points[0].y);
    assert.ok(chart.ticks[4].value >= 9007199254740993n);
});
