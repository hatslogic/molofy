<?php

namespace App\Modules\Booking\Enums;

/**
 * Stored booking_status values on boat_bookings.
 */
enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case PartiallyCancelled = 'partially_cancelled';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case PaymentUnresolved = 'payment_unresolved';

    /**
     * All stored booking status values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Statuses that can still be cancelled.
     *
     * @return list<string>
     */
    public static function cancellable(): array
    {
        return [
            self::PendingPayment->value,
            self::Confirmed->value,
            self::PartiallyCancelled->value,
            self::PaymentUnresolved->value,
        ];
    }

    /**
     * Statuses that can still be moved to another departure.
     *
     * @return list<string>
     */
    public static function movable(): array
    {
        return [
            self::PendingPayment->value,
            self::Confirmed->value,
            self::PartiallyCancelled->value,
        ];
    }

    /**
     * Statuses treated as a confirmed booking for check-in and ticket actions.
     *
     * @return list<string>
     */
    public static function confirmed(): array
    {
        return [
            self::Confirmed->value,
            self::PartiallyCancelled->value,
        ];
    }

    /**
     * Statuses that no longer take seats or remaining balance.
     *
     * @return list<string>
     */
    public static function closed(): array
    {
        return [
            self::Cancelled->value,
            self::Expired->value,
        ];
    }

    /**
     * Statuses reported on the down payment dashboard.
     *
     * @return list<string>
     */
    public static function reportable(): array
    {
        return [
            self::Confirmed->value,
            self::PartiallyCancelled->value,
            self::Cancelled->value,
            self::PaymentUnresolved->value,
        ];
    }

    /**
     * Statuses whose remaining item quantities occupy departure seats.
     *
     * @return list<string>
     */
    public static function seatTaking(): array
    {
        return [
            self::Confirmed->value,
            self::PartiallyCancelled->value,
            self::PaymentUnresolved->value,
        ];
    }
}
