export type AvailabilityStatus =
    | 'past'
    | 'closed'
    | 'full'
    | 'few'
    | 'available';

export type Availability = {
    status: AvailabilityStatus;
    free: number;
};

const BOOKING_WINDOW_MONTHS = 12;
const FEW_PLACES_THRESHOLD = 3;

/**
 * Deterministic hash so the same boat + date always yields the same availability.
 */
function hash(str: string): number {
    let h = 2166136261;

    for (let i = 0; i < str.length; i += 1) {
        h ^= str.charCodeAt(i);
        h = Math.imul(h, 16777619);
    }

    return h >>> 0;
}

/**
 * Start of local day for a Date.
 */
function startOfDay(date: Date): Date {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

/**
 * Format a local date as YYYY-MM-DD.
 */
export function toISODate(date: Date): string {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');

    return `${y}-${m}-${d}`;
}

/**
 * Parse YYYY-MM-DD as a local date.
 */
export function parseISODate(iso: string): Date | null {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso);

    if (!match) {
        return null;
    }

    const year = Number(match[1]);
    const month = Number(match[2]) - 1;
    const day = Number(match[3]);
    const date = new Date(year, month, day);

    if (
        date.getFullYear() !== year ||
        date.getMonth() !== month ||
        date.getDate() !== day
    ) {
        return null;
    }

    return date;
}

/**
 * Add months to a date (day clamped by JS Date).
 */
export function addMonths(date: Date, months: number): Date {
    return new Date(
        date.getFullYear(),
        date.getMonth() + months,
        date.getDate(),
    );
}

/**
 * Simulated seat availability for a boat on a given ISO date.
 */
export function getAvailability(
    boatId: number | string,
    capacity: number,
    iso: string,
): Availability {
    const date = parseISODate(iso);
    const today = startOfDay(new Date());

    if (!date || date <= today) {
        return { status: 'past', free: 0 };
    }

    if (date > addMonths(today, BOOKING_WINDOW_MONTHS)) {
        return { status: 'past', free: 0 };
    }

    const h = hash(`${boatId}|${iso}`);
    const roll = h % 100;

    if (roll < 8) {
        return { status: 'closed', free: 0 };
    }

    if (roll < 18) {
        return { status: 'full', free: 0 };
    }

    const free =
        roll < 36
            ? 1 + ((h >>> 8) % FEW_PLACES_THRESHOLD)
            : capacity - ((h >>> 8) % 4);

    return {
        status: free <= FEW_PLACES_THRESHOLD ? 'few' : 'available',
        free,
    };
}

/**
 * First bookable day within the next ~4 months, or tomorrow as fallback.
 */
export function firstAvailableDate(
    boatId: number | string,
    capacity: number,
): Date {
    const today = startOfDay(new Date());

    for (let i = 1; i < 120; i += 1) {
        const day = new Date(
            today.getFullYear(),
            today.getMonth(),
            today.getDate() + i,
        );
        if (getAvailability(boatId, capacity, toISODate(day)).free > 0) {
            return day;
        }
    }

    return new Date(today.getFullYear(), today.getMonth(), today.getDate() + 1);
}

export const BOOKING_WINDOW = BOOKING_WINDOW_MONTHS;
