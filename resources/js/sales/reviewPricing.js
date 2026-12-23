const UNITS_PER_KYATTHA = 12800n;
const UNITS_PER_PAE = 800n;

export function normalizeDigits(text) {
    return text.trim().replace(/[\u1040-\u1049]/g, digit => String(digit.charCodeAt(0) - 0x1040));
}

function weightUnits({ kyattha = 0, pae, yway }) {
    // The server and charge editor provide a validated yway decimal (up to two places).
    const [whole, fraction = ''] = String(yway).split('.');
    return BigInt(kyattha) * UNITS_PER_KYATTHA + BigInt(pae) * UNITS_PER_PAE
        + BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
}

function roundedValue(units, rate) {
    return (units * BigInt(rate) + UNITS_PER_KYATTHA / 2n) / UNITS_PER_KYATTHA;
}

export const isStoneSet = item => item.piece_type === 'stone_set';

export function stoneSetIssue(item) {
    if (!isStoneSet(item)) return '';
    if (!item.net || weightUnits(item.net) <= 0n || weightUnits(item.net) > weightUnits(item.weight)) {
        return 'sale.stoneNetRequired';
    }
    if (!item.gemstones?.length || item.gemstones.some(stone => !Number.isSafeInteger(stone.value) || stone.value < 0)) {
        return 'sale.stoneValueRequired';
    }
    return '';
}

export function reviewPiece(item, rate) {
    if (item.wastage == null || item.workmanship == null || !rate?.amount) return null;

    if (stoneSetIssue(item)) return null;
    const stoneSet = isStoneSet(item);
    const goldWeight = stoneSet ? item.net : item.weight;
    const gemstoneValue = stoneSet ? item.gemstones.reduce((sum, stone) => sum + BigInt(stone.value), 0n) : 0n;
    const gold = roundedValue(weightUnits(goldWeight), rate.amount);
    const wastage = roundedValue(weightUnits(item.wastage), rate.amount);
    const workmanship = BigInt(item.workmanship);
    return { ...item, rate, gold, goldWeight, gemstoneValue, wastageWeight: item.wastage, wastage, workmanship,
        total: gold + gemstoneValue + wastage + workmanship };
}

export function checkoutLines(items) {
    return items.map(item => ({
        code: item.code, grade: item.grade.id, gross: weightUnits(item.weight).toString(),
        wastage: weightUnits(item.wastageWeight).toString(), workmanship: item.workmanship.toString(),
        rate: String(item.rate.amount), source: item.rate.source,
        ...(isStoneSet(item) ? {
            composition: {
                net: weightUnits(item.goldWeight).toString(),
                gemstones: item.gemstones.map(({ type, quantity, value }) => ({ type, quantity, value })),
            },
        } : {}),
    }));
}

export function reviewTotals(items, discountText) {
    const subtotal = items.reduce((sum, item) => sum + item.total, 0n);
    const digits = normalizeDigits(discountText);
    if (digits.length > 30 || !/^[0-9]*$/.test(digits)) {
        return { subtotal, error: 'sale.reviewDiscountInvalid', due: null };
    }
    const discount = BigInt(digits || '0');
    if (discount > subtotal) {
        return { subtotal, error: 'sale.reviewDiscountTooHigh', due: null };
    }
    if (discount === subtotal) {
        return { subtotal, error: 'sale.reviewPositiveDue', due: null };
    }
    return { subtotal, discount, error: null, due: subtotal - discount };
}
