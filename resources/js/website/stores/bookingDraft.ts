import { defineStore } from 'pinia';
import { ref } from 'vue';
import type { WebsiteBookingVisitor } from '@/types';

export type BookingVisitorDraft = {
    firstName: string;
    lastName: string;
    email: string;
    phone: string;
    street: string;
    postalCity: string;
    country: string;
    referral: string;
    requests: string;
    newsletter: boolean;
};

export type BookingSelectionInput = {
    boatSlug: string | null;
    date?: string | null;
    adults?: number | null;
    children?: number | null;
    /**
     * True on browser back/forward: restored history props are a stale
     * snapshot, so keep the stored draft for the same boat as-is.
     */
    preserveStored?: boolean;
};

/**
 * Transient flag set by the layout's popstate listener and cleared after
 * the history navigation completes. Not part of persisted state.
 */
let historyRestorePending = false;

export const markHistoryRestore = (): void => {
    historyRestorePending = true;
};

export const clearHistoryRestore = (): void => {
    historyRestorePending = false;
};

export const consumeHistoryRestore = (): boolean => {
    const pending = historyRestorePending;
    historyRestorePending = false;
    return pending;
};

const emptyVisitor = (): BookingVisitorDraft => ({
    firstName: '',
    lastName: '',
    email: '',
    phone: '',
    street: '',
    postalCity: '',
    country: '',
    referral: '',
    requests: '',
    newsletter: false,
});

const sanitizeAdults = (value?: number | null): number =>
    typeof value === 'number' && Number.isFinite(value) && value >= 1
        ? Math.floor(value)
        : 1;

const sanitizeChildren = (value?: number | null): number =>
    typeof value === 'number' && Number.isFinite(value) && value >= 0
        ? Math.floor(value)
        : 0;

const sanitizeDate = (value?: string | null): string | null =>
    typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)
        ? value
        : null;

const visitorHasValues = (visitor: BookingVisitorDraft): boolean =>
    Boolean(
        visitor.firstName ||
        visitor.lastName ||
        visitor.email ||
        visitor.phone ||
        visitor.street ||
        visitor.postalCity ||
        visitor.country ||
        visitor.referral ||
        visitor.requests ||
        visitor.newsletter,
    );

const normalizeVisitor = (
    visitor?: WebsiteBookingVisitor | BookingVisitorDraft | null,
): BookingVisitorDraft | null => {
    if (!visitor) {
        return null;
    }

    return {
        firstName: visitor.firstName ?? '',
        lastName: visitor.lastName ?? '',
        email: visitor.email ?? '',
        phone: visitor.phone ?? '',
        street: visitor.street ?? '',
        postalCity: visitor.postalCity ?? '',
        country: visitor.country ?? '',
        referral: visitor.referral ?? '',
        requests: visitor.requests ?? '',
        newsletter: visitor.newsletter ?? false,
    };
};

/**
 * Pre-submit booking draft cache (localStorage via Pinia persistence).
 *
 * The Laravel session draft / pending booking stays authoritative once a
 * step is submitted; this store only survives a refresh before Continue.
 */
export const useBookingDraft = defineStore(
    'website-booking-draft',
    () => {
        const boatSlug = ref<string | null>(null);
        const date = ref<string | null>(null);
        const adults = ref(1);
        const children = ref(0);
        const visitor = ref<BookingVisitorDraft>(emptyVisitor());

        const resetSelection = (): void => {
            date.value = null;
            adults.value = 1;
            children.value = 0;
            visitor.value = emptyVisitor();
        };

        const clearDraft = (): void => {
            boatSlug.value = null;
            resetSelection();
        };

        const clearDate = (): void => {
            date.value = null;
        };

        /**
         * Seed from server props: a new or different boat initializes from the
         * server draft; for the same boat, keep the stored selection so unsaved
         * date/guest edits survive reloads and back navigation.
         */
        const syncSelection = (input: BookingSelectionInput): void => {
            const slug = input.boatSlug?.trim() ? input.boatSlug : null;

            if (!slug) {
                return;
            }

            if (boatSlug.value !== slug) {
                boatSlug.value = slug;
                resetSelection();
                date.value = sanitizeDate(input.date);
                adults.value = sanitizeAdults(input.adults);
                children.value = sanitizeChildren(input.children);
                return;
            }

            if (input.preserveStored) {
                return;
            }

            if (date.value === null && input.date) {
                date.value = sanitizeDate(input.date);
            }
        };

        const setSelection = (input: BookingSelectionInput): void => {
            const slug = input.boatSlug?.trim() ? input.boatSlug : null;

            if (slug && boatSlug.value !== slug) {
                visitor.value = emptyVisitor();
            }

            boatSlug.value = slug;
            date.value = sanitizeDate(input.date);
            adults.value = sanitizeAdults(input.adults);
            children.value = sanitizeChildren(input.children);
        };

        /**
         * Seed visitor details: a saved server visitor wins, but an empty
         * server placeholder must not wipe unsaved input restored on refresh.
         */
        const syncVisitor = (
            slug: string | null,
            serverVisitor?: WebsiteBookingVisitor | null,
            preserveStored = false,
        ): void => {
            const normalizedSlug = slug?.trim() ? slug : null;

            if (!normalizedSlug) {
                return;
            }

            if (boatSlug.value !== normalizedSlug) {
                boatSlug.value = normalizedSlug;
                resetSelection();
            } else if (preserveStored) {
                return;
            }

            const incoming = normalizeVisitor(serverVisitor);

            if (incoming && visitorHasValues(incoming)) {
                visitor.value = incoming;
            }
        };

        const setVisitor = (
            slug: string | null,
            next: Partial<BookingVisitorDraft>,
        ): void => {
            const normalizedSlug = slug?.trim() ? slug : null;

            if (normalizedSlug && boatSlug.value !== normalizedSlug) {
                boatSlug.value = normalizedSlug;
                visitor.value = emptyVisitor();
            }

            visitor.value = { ...visitor.value, ...next };
        };

        return {
            boatSlug,
            date,
            adults,
            children,
            visitor,
            clearDraft,
            clearDate,
            syncSelection,
            setSelection,
            syncVisitor,
            setVisitor,
        };
    },
    {
        persist:
            typeof window !== 'undefined'
                ? {
                      key: 'website-booking-draft',
                      storage: window.localStorage,
                      pick: ['boatSlug', 'date', 'adults', 'children'],
                  }
                : false,
    },
);
