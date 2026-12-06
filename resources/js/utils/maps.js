/**
 * Google Maps helpers (no API key needed).
 * A "location" is either "lat,lng" or an address/place name.
 */

// Pull coordinates out of a pasted Google Maps link; otherwise return the text as-is.
export function normalizeLocation(input) {
    const text = String(input || '').trim();
    if (!text) return '';
    const patterns = [
        /@(-?\d{1,2}\.\d+),\s*(-?\d{1,3}\.\d+)/,          // .../@6.69,124.67,17z
        /!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/,          // ...!3d6.69!4d124.67
        /[?&](?:q|query|ll|destination)=(-?\d{1,2}\.\d+),\s*(-?\d{1,3}\.\d+)/,
        /^(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)$/,       // plain "6.69, 124.67"
    ];
    for (const re of patterns) {
        const m = text.match(re);
        if (m) return `${m[1]},${m[2]}`;
    }
    return text;
}

export function isShortMapsLink(input) {
    return /maps\.app\.goo\.gl|goo\.gl\/maps/i.test(String(input || ''));
}

export function mapEmbedUrl(location) {
    return `https://maps.google.com/maps?q=${encodeURIComponent(location)}&z=16&output=embed`;
}

export function mapDirectionsUrl(location) {
    return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(location)}`;
}
