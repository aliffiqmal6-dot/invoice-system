/**
 * Display helpers. Money math in the browser uses BigInt on whole sen, mirroring the server's
 * DocumentCalculator (half-up rounding), so the preview never drifts because of floating point.
 * The server always recalculates and its numbers are the ones saved.
 */

export function formatDate(iso: string | null | undefined, locale: string): string {
    if (!iso) return '-';
    const date = new Date(iso.length === 10 ? `${iso}T00:00:00` : iso);
    return date.toLocaleDateString(locale === 'en' ? 'en-MY' : 'ms-MY', { day: 'numeric', month: 'short', year: 'numeric' });
}

export function formatDateTime(iso: string | null | undefined, locale: string): string {
    if (!iso) return '-';
    return new Date(iso).toLocaleString(locale === 'en' ? 'en-MY' : 'ms-MY', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

/** "1,250.50" → 125050n, or null when not a valid amount (max 2 decimals). */
export function parseSen(value: string): bigint | null {
    const clean = value.replace(/^\s*RM\s*/i, '').replace(/[,\s]/g, '');
    const m = /^(\d{1,13})(?:\.(\d{1,2}))?$/.exec(clean);
    if (!m) return null;
    return BigInt(m[1]!) * 100n + BigInt((m[2] ?? '0').padEnd(2, '0'));
}

/** "1.5" → 1500n (thousandths), or null when invalid (max 3 decimals). */
export function parseQuantity(value: string): bigint | null {
    const m = /^(\d{1,6})(?:\.(\d{1,3}))?$/.exec(value.trim());
    if (!m) return null;
    return BigInt(m[1]!) * 1000n + BigInt((m[2] ?? '0').padEnd(3, '0'));
}

function divHalfUp(numerator: bigint, divisor: bigint): bigint {
    return (numerator * 2n + divisor) / (divisor * 2n);
}

export function lineAmountSen(quantity: string, unitPrice: string): bigint | null {
    const q = parseQuantity(quantity);
    const p = parseSen(unitPrice);
    if (q === null || p === null) return null;
    return divHalfUp(q * p, 1000n);
}

export function discountSen(subtotal: bigint, type: string, value: string): bigint {
    if (type === 'none' || value.trim() === '') return 0n;
    const v = parseSen(value);
    if (v === null) return 0n;
    return type === 'percent' ? divHalfUp(subtotal * v, 10000n) : v;
}

export function formatSen(sen: bigint, withSymbol = true): string {
    const negative = sen < 0n;
    const abs = negative ? -sen : sen;
    const whole = (abs / 100n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const cents = (abs % 100n).toString().padStart(2, '0');
    return `${negative ? '-' : ''}${withSymbol ? 'RM ' : ''}${whole}.${cents}`;
}

/** Malaysian mobile number → wa.me format (e.g. 012-345 6789 → 60123456789). */
export function whatsappNumber(phone: string | null | undefined): string | null {
    if (!phone) return null;
    let digits = phone.replace(/\D/g, '');
    if (digits.startsWith('0')) digits = `6${digits}`;
    return digits.length >= 10 ? digits : null;
}
