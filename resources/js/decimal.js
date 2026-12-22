// Exact decimal math with BigInt, the same rules as DecimalNumber.php: 4 decimals, rounded half up.
// It is only for showing totals while typing. The server always calculates the real total.
const SCALE = 10000n;
const MAX_TOTAL = 99999999999999999999n; // 9,999,999,999,999,999.9999, the limit of decimal(20,4)

const parse = (value) => {
    const parts = /^(\d+)(?:\.(\d{1,4}))?$/.exec(value.trim());

    return parts ? BigInt(parts[1]) * SCALE + BigInt((parts[2] ?? '').padEnd(4, '0')) : null;
};

const format = (scaled) => {
    const integer = (scaled / SCALE).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const fraction = (scaled % SCALE).toString().padStart(4, '0').replace(/0+$/, '');

    return fraction ? integer + '.' + fraction : integer;
};

/** "500000" becomes "500,000", or null when the number is missing or not complete. */
export const readable = (value) => {
    const scaled = parse(value);

    return scaled === null ? null : format(scaled);
};

/** quantity x price, where the price is for priceFor units. Returns { text, valid }, or null when a number is missing or not complete. */
export const total = (quantity, price, priceFor = '1') => {
    const left = parse(quantity);
    const right = parse(price);

    if (left === null || right === null) {
        return null;
    }

    const divisor = SCALE * BigInt(priceFor);
    const scaled = (left * right + divisor / 2n) / divisor;

    return { text: format(scaled), valid: scaled > 0n && scaled <= MAX_TOTAL };
};

/** An approximate total for people, rounded to 0-4 decimals. Returns null when it cannot be calculated or is zero. */
export const estimate = (quantity, price, unitsInQuantity, decimals) => {
    const left = parse(quantity);
    const right = parse(price);

    if (left === null || right === null) {
        return null;
    }

    // The product has 8 decimals.
    const step = 10n ** BigInt(8 - decimals);
    const rounded = ((left * right * BigInt(unitsInQuantity) + step / 2n) / step) * 10n ** BigInt(4 - decimals);

    return rounded > 0n ? format(rounded) : null;
};

/**
 * The largest quantity that a balance can pay for, rounded down so that its total is never more than the balance.
 * Returns { text, isLimited }, or null when it is zero. It is limited when the largest quantity of one trade is reached.
 */
export const largestQuantity = (balance, price, unitsInQuantity, decimals, limit) => {
    const step = 10n ** BigInt(4 - decimals);
    const affordable = (parse(balance) * SCALE) / (parse(price) * BigInt(unitsInQuantity));
    const rounded = (affordable / step) * step;
    const largest = parse(limit);
    const isLimited = rounded > largest;
    const quantity = isLimited ? largest : rounded;

    return quantity > 0n ? { text: format(quantity).replaceAll(',', ''), isLimited } : null;
};
