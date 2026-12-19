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

export function reviewPiece(item, rate) {
    if (item.wastage == null || item.workmanship == null || !rate?.amount) return null;

    const gold = roundedValue(weightUnits(item.weight), rate.amount);
    const wastage = roundedValue(weightUnits(item.wastage), rate.amount);
    const workmanship = BigInt(item.workmanship);
    return { ...item, rate, gold, wastageWeight: item.wastage, wastage, workmanship, total: gold + wastage + workmanship };
}

export function checkoutLines(items) {
    return items.map(item => ({
        code: item.code, grade: item.grade.id, gross: weightUnits(item.weight).toString(),
        wastage: weightUnits(item.wastageWeight).toString(), workmanship: item.workmanship.toString(),
        rate: String(item.rate.amount), source: item.rate.source,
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
    return { subtotal, discount, error: null, due: subtotal - discount };
}
