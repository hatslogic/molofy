export const DEPOSIT_RATE = 0.1;

export type BookingDraft = {
    date: string | null;
    adults: number;
    children: number;
};

export type PriceLine = {
    label: string;
    detail: string;
    amount: number;
};

export type BookingPrice = {
    adultPrice: number;
    childPrice: number;
    guests: number;
    lines: PriceLine[];
    total: number;
    deposit: number;
    onBoard: number;
};

/**
 * Parse display prices like "€150" into a number.
 */
export function parseMoney(value: string | number): number {
    if (typeof value === 'number') {
        return value;
    }

    const parsed = Number(String(value).replace(/[^\d.]/g, ''));

    return Number.isFinite(parsed) ? parsed : 0;
}

/**
 * Format a euro amount for display.
 */
export function formatMoney(amount: number): string {
    return `€${Math.round(amount)}`;
}

/**
 * Build guest count label for adults and children.
 */
export function guestText(draft: BookingDraft): string {
    const parts = [
        `${draft.adults} ${draft.adults === 1 ? 'adult' : 'adults'}`,
    ];

    if (draft.children > 0) {
        parts.push(
            `${draft.children} ${draft.children === 1 ? 'child' : 'children'}`,
        );
    }

    return parts.join(', ');
}

/**
 * Calculate booking totals and deposit from boat rates and guest counts.
 */
export function calcPrice(
    adultPriceRaw: string | number,
    childPriceRaw: string | number,
    draft: BookingDraft,
): BookingPrice {
    const adultPrice = parseMoney(adultPriceRaw);
    const childPrice = parseMoney(childPriceRaw);
    const guests = draft.adults + draft.children;
    const lines: PriceLine[] = [];

    if (draft.adults > 0) {
        lines.push({
            label: `${draft.adults} ${draft.adults === 1 ? 'adult' : 'adults'}`,
            detail: `${draft.adults} × ${formatMoney(adultPrice)}`,
            amount: draft.adults * adultPrice,
        });
    }

    if (draft.children > 0) {
        lines.push({
            label: `${draft.children} ${draft.children === 1 ? 'child' : 'children'}`,
            detail: `${draft.children} × ${formatMoney(childPrice)}`,
            amount: draft.children * childPrice,
        });
    }

    const total = lines.reduce((sum, line) => sum + line.amount, 0);
    const deposit = Math.round(total * DEPOSIT_RATE);

    return {
        adultPrice,
        childPrice,
        guests,
        lines,
        total,
        deposit,
        onBoard: total - deposit,
    };
}

/**
 * Format an ISO date for booking summaries.
 */
export function formatBookingDate(iso: string | null): string {
    if (!iso) {
        return '';
    }

    return new Date(`${iso}T12:00:00`).toLocaleDateString('en-GB', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

/**
 * Short date label for boarding passes.
 */
export function formatBookingDateShort(iso: string | null): string {
    if (!iso) {
        return '';
    }

    return new Date(`${iso}T12:00:00`).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}
