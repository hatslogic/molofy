import type { BookingDraft } from '@/website/utils/bookingPrice';

export type BookingDraftQuery = {
    boat?: string;
    date?: string;
    adults?: number;
    children?: number;
    ref?: string;
};

/**
 * Build Wayfinder query options that carry boat slug and booking draft fields.
 */
export function bookingDraftUrlQuery(
    boatSlug: string | null | undefined,
    draft: BookingDraft,
    extra: { ref?: string } = {},
): { query: BookingDraftQuery } | undefined {
    if (!boatSlug) {
        return undefined;
    }

    const query: BookingDraftQuery = { boat: boatSlug };

    if (draft.date) {
        query.date = draft.date;
    }

    query.adults = Math.max(1, draft.adults);
    query.children = Math.max(0, draft.children);

    if (extra.ref) {
        query.ref = extra.ref;
    }

    return { query };
}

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
        typeof input.date === 'string' &&
        /^\d{4}-\d{2}-\d{2}$/.test(input.date)
            ? input.date
            : null;

    return { date, adults, children };
}
