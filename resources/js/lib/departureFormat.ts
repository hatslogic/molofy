/**
 * Format a local date as a YYYY-MM-DD key.
 */
export function toDateKey(date: Date): string {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

/**
 * Format a YYYY-MM-DD date key as a long local date, e.g. "December 13, 2026".
 */
export function formatDepartureDate(date: string, locale: string): string {
    const [year, month, day] = date.split('-').map(Number);

    return new Intl.DateTimeFormat(locale, { dateStyle: 'long' }).format(
        new Date(year, month - 1, day),
    );
}

/**
 * Format a HH:mm wall-clock time in the active locale, e.g. "9:00 AM".
 */
export function formatDepartureTime(time: string, locale: string): string {
    const [hours, minutes] = time.split(':').map(Number);

    return new Intl.DateTimeFormat(locale, { timeStyle: 'short' }).format(
        new Date(2000, 0, 1, hours, minutes),
    );
}

/**
 * Format a decimal money string in the booking currency.
 */
export function formatMoney(
    amount: string,
    currency: string,
    locale: string,
): string {
    return new Intl.NumberFormat(locale, {
        style: 'currency',
        currency,
    }).format(Number(amount));
}
