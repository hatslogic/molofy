import { useBookingFormat } from '@/composables/bookings/useBookingFormat';
import { useTranslations } from '@/composables/useTranslations';
import type {
    BookingDetail,
    BookingView,
    BookingViewItem,
} from '@/types/booking';

/**
 * Map the Inertia booking payload onto the details-page view model.
 */
export function useBookingView() {
    const { t } = useTranslations();
    const { formatDate, formatDateTime } = useBookingFormat();

    /**
     * Translate a booking, payment or entry status for display.
     */
    const statusLabel = (status: string): string => {
        const labels: Record<string, string> = {
            pending_payment: t('Pending'),
            confirmed: t('Confirmed'),
            partially_cancelled: t('Partially cancelled'),
            cancelled: t('Cancelled'),
            expired: t('Expired'),
            payment_unresolved: t('Examination required'),
            paid: t('Paid'),
            pending: t('Pending'),
            failed: t('Failed'),
            refunded: t('Refunded'),
            partially_refunded: t('Partially refunded'),
            refund_pending: t('Refund pending'),
            examination_required: t('Examination required'),
            checked_in: t('Checked in'),
            not_checked_in: t('Did not check in'),
            none: '—',
        };

        return labels[status] ?? status;
    };

    /**
     * Classify remaining tickets as adults or children from the item name.
     */
    const passengerCounts = (
        items: BookingViewItem[],
    ): { adults: number; children: number } => {
        let adults = 0;
        let children = 0;

        for (const item of items) {
            if (isChildItem(item.name)) {
                children += item.remaining;
            } else {
                adults += item.remaining;
            }
        }

        return { adults, children };
    };

    /**
     * Build the view model used by the booking details sections.
     */
    const toBookingView = (booking: BookingDetail): BookingView => {
        const items = booking.experience.items.map((item) => ({
            ...item,
            remaining: item.quantity - item.cancelled_quantity,
        }));
        const passengers = passengerCounts(items);
        const adult = items.find(
            (item) => item.remaining > 0 && !isChildItem(item.name),
        );
        const child = items.find((item) => isChildItem(item.name));

        return {
            id: booking.id,
            reference: booking.booking_reference,
            currency: booking.currency,
            within_free_period: booking.within_free_period,
            deposit_percentage: booking.deposit_percentage,
            has_partial_cancellation: booking.has_partial_cancellation,
            guest: {
                firstName: booking.guest.first_name ?? '',
                lastName: booking.guest.last_name ?? '',
                email: booking.guest.email ?? '',
                phone: booking.guest.mobile_number ?? '',
            },
            experience: {
                name: booking.experience.title,
                operator: booking.experience.provider_name,
                departure: `${formatDate(booking.experience.departure_date)}, ${booking.experience.departure_time}`,
                departureDate: booking.experience.departure_date,
                departureTime: booking.experience.departure_time,
                adultPrice: adult?.unit_price ?? items[0]?.unit_price ?? 0,
                childPrice: child?.unit_price ?? 0,
                ticketCount: booking.experience.guests,
                items,
            },
            payment: {
                total: booking.payment.total_amount,
                deposit: booking.payment.deposit_paid,
                balance: booking.payment.balance_due ?? 0,
                status: statusLabel(booking.payment_status),
            },
            boarding: {
                status: statusLabel(booking.entry_status),
                checkedInAt: booking.boarding.checked_in_at
                    ? formatDateTime(booking.boarding.checked_in_at)
                    : null,
                ticketStatus:
                    booking.boarding.scan_method === 'qr'
                        ? t('Scanned')
                        : booking.boarding.has_ticket
                          ? t('Issued')
                          : t('Not issued'),
            },
            passengers,
            notes: booking.notes,
            abilities: booking.abilities,
            timeline: booking.timeline,
            move_options: booking.move_options,
        };
    };

    return { toBookingView };
}

/**
 * Detect a child ticket from the stored item name.
 */
function isChildItem(name: string): boolean {
    const value = name.toLowerCase();

    return (
        value.includes('child') ||
        value.includes('kind') ||
        value.includes('bambin')
    );
}
