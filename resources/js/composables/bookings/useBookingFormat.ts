import { useTranslations } from '@/composables/useTranslations';

/**
 * Format booking money, dates and times for the active locale.
 */
export function useBookingFormat() {
    const { locale } = useTranslations();

    /**
     * Format an amount as currency, e.g. €580.00.
     */
    const formatMoney = (amount: number, currency: string): string =>
        new Intl.NumberFormat(locale.value, {
            style: 'currency',
            currency,
        }).format(amount);

    /**
     * Format a Y-m-d date, e.g. December 12, 2026.
     */
    const formatDate = (date: string, withYear = true): string => {
        const [year, month, day] = date.split('-').map(Number);

        return new Intl.DateTimeFormat(locale.value, {
            day: 'numeric',
            month: 'long',
            ...(withYear ? { year: 'numeric' } : {}),
        }).format(new Date(year, month - 1, day));
    };

    /**
     * Format a Y-m-d date and H:i time together, e.g. December 12, 9:00 AM.
     */
    const formatDeparture = (
        date: string,
        time: string,
        withYear = false,
    ): string => {
        const [year, month, day] = date.split('-').map(Number);
        const [hours, minutes] = time.split(':').map(Number);

        return new Intl.DateTimeFormat(locale.value, {
            day: 'numeric',
            month: 'long',
            ...(withYear ? { year: 'numeric' } : {}),
            hour: 'numeric',
            minute: '2-digit',
        }).format(new Date(year, month - 1, day, hours, minutes));
    };

    /**
     * Format an ISO timestamp as a short date and time.
     */
    const formatDateTime = (iso: string | null): string =>
        iso
            ? new Intl.DateTimeFormat(locale.value, {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              }).format(new Date(iso))
            : '—';

    return { formatMoney, formatDate, formatDeparture, formatDateTime };
}
