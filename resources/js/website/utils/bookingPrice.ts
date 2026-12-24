import { currencyConfig } from '@/lib/currency';
import type {
    WebsiteAvailabilityMap,
    WebsiteDeposit,
    WebsiteExperienceDetail,
} from '@/types';

/** Fallback deposit percentage when no setting is provided. */
const DEFAULT_DEPOSIT_PERCENT = 10;

export type BookingDraft = {
    date: string | null;
    adults: number;
    children: number;
};

type CategoryLabels = Pick<
    WebsiteExperienceDetail,
    'adultLabel' | 'childLabel'
>;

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
 * Format a website amount for display without rounding away cents.
 */
export function formatMoney(amount: number): string {
    const { symbol } = currencyConfig();

    return `${symbol}${amount.toFixed(2)}`;
}

/**
 * Resolve adult / child category display names from experience props.
 */
export function categoryLabels(boat?: Partial<CategoryLabels> | null): {
    adultLabel: string;
    childLabel: string;
} {
    return {
        adultLabel: boat?.adultLabel?.trim() || 'Adults',
        childLabel: boat?.childLabel?.trim() || 'Children',
    };
}

/**
 * Build guest count label for adults and children.
 */
export function guestText(
    draft: BookingDraft,
    labels?: Partial<CategoryLabels> | null,
): string {
    const { adultLabel, childLabel } = categoryLabels(labels);
    const parts = [`${draft.adults} ${adultLabel}`];

    if (draft.children > 0) {
        parts.push(`${draft.children} ${childLabel}`);
    }

    return parts.join(', ');
}

/**
 * Human-readable deposit label from a deposit setting.
 */
export function depositLabel(deposit?: WebsiteDeposit | null): string {
    if (
        deposit?.rule_type === 'fixed_per_seat' &&
        deposit.fixed_amount != null
    ) {
        return `${formatMoney(deposit.fixed_amount)} per guest`;
    }

    return `${trimPercent(depositPercent(deposit))}%`;
}

/**
 * Resolve adult and child prices for a selected date, falling back to the undated boat rates.
 */
export function pricesForDate(
    boat: Pick<WebsiteExperienceDetail, 'priceAdult' | 'priceChild'>,
    availability: WebsiteAvailabilityMap = {},
    date: string | null = null,
): { adultPrice: string; childPrice: string } {
    const day = date ? availability[date] : undefined;

    return {
        adultPrice: day?.adultPrice || boat.priceAdult,
        childPrice: day?.childPrice || boat.priceChild,
    };
}

/**
 * Percentage used for deposits when no fixed-per-seat rule applies.
 */
function depositPercent(deposit?: WebsiteDeposit | null): number {
    if (deposit?.rule_type === 'percentage' && deposit.percentage != null) {
        return deposit.percentage;
    }

    return DEFAULT_DEPOSIT_PERCENT;
}

/**
 * Trim trailing zeros from a percentage for display.
 */
function trimPercent(value: number): string {
    return Number.isInteger(value)
        ? String(value)
        : String(Number(value.toFixed(2)));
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
