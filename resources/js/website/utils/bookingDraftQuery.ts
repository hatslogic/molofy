import type { BookingDraft } from '@/website/utils/bookingPrice';

/**
 * Normalize draft values coming from Inertia props.
 */
export function draftFromProps(input: {
    date?: string | null;
    adults?: number | null;
    children?: number | null;
}): BookingDraft {
    const adults =
        typeof input.adults === 'number' && input.adults >= 1
            ? Math.floor(input.adults)
            : 1;

    const children =
        typeof input.children === 'number' && input.children >= 0
            ? Math.floor(input.children)
            : 0;

    const date =
        typeof input.date === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(input.date)
            ? input.date
            : null;

    return { date, adults, children };
}
