<?php

namespace App\Modules\Booking\Enums;

/**
 * Derived booking payment statuses on boat_bookings.
 */
enum PaymentStatus: string
{
    case Paid = 'paid';
    case Pending = 'pending';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';
    case RefundPending = 'refund_pending';
    case ExaminationRequired = 'examination_required';

    /**
     * All derived payment status values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Payment statuses that need staff attention on an open booking.
     *
     * @return list<string>
     */
    public static function unresolved(): array
    {
        return [
            self::Failed->value,
            self::RefundPending->value,
            self::ExaminationRequired->value,
        ];
    }
}
