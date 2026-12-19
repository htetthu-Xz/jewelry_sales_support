// Preserve whole-MMK precision while scaling coordinates into the fixed SVG viewport.
export function salesChart(series) {
    const amounts = series.map(({ amount }) => BigInt(amount));
    const peak = amounts.reduce((max, amount) => amount > max ? amount : max, 0n);
    const target = (peak + 3n) / 4n || 1n;
    const base = 10n ** BigInt(target.toString().length - 1);
    const step = [1n, 2n, 5n, 10n].map(n => n * base).find(n => n >= target);
    const max = 4n * step;
    const yFor = amount => 216 - Number(amount * 18000n / max) / 100;
    const ticks = [0n, 1n, 2n, 3n, 4n].map(n => ({ value: n * step, y: yFor(n * step) }));
    const points = series.map((row, i) => ({ ...row, x: 42 + i * 72, y: yFor(amounts[i]) }));
    const line = points.map(({ x, y }, i) => `${i ? 'L' : 'M'} ${x} ${y}`).join(' ');
    const fill = `${line} L ${points.at(-1).x} 216 L ${points[0].x} 216 Z`;
    return { ticks, points, line, fill };
}
