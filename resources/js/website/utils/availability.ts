import type { WebsiteAvailabilityMap } from '@/types';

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

/** Months ahead that can be booked on the public calendar. */
export const BOOKING_WINDOW = 12;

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
 * Seat availability for a date from the server map (or closed when missing).
 */
export function getAvailability(
    iso: string,
    availability: WebsiteAvailabilityMap = {},
    capacity = 0,
): Availability {
    const date = parseISODate(iso);
    const today = startOfDay(new Date());

    if (!date || date <= today) {
        return { status: 'past', free: 0 };
    }

    if (date > addMonths(today, BOOKING_WINDOW)) {
        return { status: 'past', free: 0 };
    }

    const day = availability[iso];

    if (!day) {
        return { status: 'closed', free: 0 };
    }

    const free = Math.max(0, Math.min(day.free, capacity || day.free));
    const status = (day.status ||
        (free <= 0
            ? 'full'
            : free <= 3
              ? 'few'
              : 'available')) as AvailabilityStatus;

    if (free <= 0) {
        return { status: 'full', free: 0 };
    }

    return { status, free };
}

/**
 * First bookable day from the availability map, or tomorrow as fallback.
 */
export function firstAvailableDate(
    availability: WebsiteAvailabilityMap = {},
    capacity = 0,
): Date {
    const today = startOfDay(new Date());

    for (let i = 1; i < 120; i += 1) {
        const day = new Date(
            today.getFullYear(),
            today.getMonth(),
            today.getDate() + i,
        );
        const iso = toISODate(day);

        if (getAvailability(iso, availability, capacity).free > 0) {
            return day;
        }
    }

    return new Date(today.getFullYear(), today.getMonth(), today.getDate() + 1);
}
