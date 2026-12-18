import type { DepartureBookingStatus } from '@/types/departures';

/**
 * Translation key and Bootstrap colour for each booking status badge.
 */
export const bookingStatusMeta: Record<
    DepartureBookingStatus,
    { label: string; variant: 'success' | 'warning' | 'danger' | 'secondary' }
> = {
    pending_payment: { label: 'Pending Payment', variant: 'warning' },
    confirmed: { label: 'Confirmed', variant: 'success' },
    partially_cancelled: { label: 'Partially Cancelled', variant: 'warning' },
    cancelled: { label: 'Cancelled', variant: 'danger' },
    expired: { label: 'Expired', variant: 'secondary' },
    payment_unresolved: { label: 'Payment Unresolved', variant: 'danger' },
    refunded: { label: 'Refunded', variant: 'warning' },
    refund_pending: { label: 'Refund Pending', variant: 'warning' },
};
