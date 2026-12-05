/**
 * Format a number as Philippine pesos, e.g. 6500 -> "₱6,500.00".
 */
export function peso(value, decimals = true) {
    const n = Number(value) || 0;
    return '₱' + n.toLocaleString('en-PH', {
        minimumFractionDigits: decimals ? 2 : 0,
        maximumFractionDigits: decimals ? 2 : 0,
    });
}

/**
 * Turn a display phone number into a tel: link.
 */
export function telHref(phone) {
    return 'tel:' + String(phone || '').replace(/[^0-9+]/g, '');
}
