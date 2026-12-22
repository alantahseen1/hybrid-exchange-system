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

/** Returns { text, valid }, or null when a number is missing or not complete. */
export const total = (quantity, price) => {
    const left = parse(quantity);
    const right = parse(price);

    if (left === null || right === null) {
        return null;
    }

    const scaled = (left * right + SCALE / 2n) / SCALE;

    return { text: format(scaled), valid: scaled > 0n && scaled <= MAX_TOTAL };
};
