import { encodeQr, qrToPng, qrToSvg } from './qrcode';

/**
 * Render boarding-pass QR markup as a scannable SVG string.
 */
export function boardingQrSvg(payload: string, title: string): string {
    return qrToSvg(encodeQr(payload), title);
}

/**
 * Build a downloadable PNG data URL for the boarding QR.
 */
export function boardingQrPng(payload: string, pixelsPerModule = 12): string {
    return qrToPng(encodeQr(payload), pixelsPerModule);
}

/**
 * Build a MOLOFY-style booking reference from an ISO date.
 */
export function generateBookingReference(isoDate: string): string {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    const random = new Uint32Array(5);

    if (typeof crypto !== 'undefined' && crypto.getRandomValues) {
        crypto.getRandomValues(random);
    } else {
        random.forEach((_, index) => {
            random[index] = Math.floor(Math.random() * 1e9);
        });
    }

    const code = Array.from(random, (n) => chars[n % chars.length]).join('');
    const stamp = isoDate.replaceAll('-', '').slice(2);

    return `MLF-${stamp}-${code}`;
}
