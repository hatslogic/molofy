<?php

namespace App\Modules\Booking\Observers;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Services\BookingHistory;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;

/**
 * Keep boat_bookings.payment_status in sync when payment-related rows change.
 */
class BookingPaymentStatusObserver
{
    /**
     * Create a new observer instance.
     */
    public function __construct(
        private readonly BookingHistory $history,
    ) {}

    /**
     * Sync when a payment, refund, or booking status changes.
     */
    public function saved(BoatPayment|BoatRefund|BoatBooking $model): void
    {
        if ($model instanceof BoatPayment) {
            $this->logPayment($model);
        }

        if ($model instanceof BoatBooking && ! $model->wasChanged('booking_status')) {
            return;
        }

        $this->sync($this->bookingFor($model));
    }

    /**
     * Sync when a payment or refund is removed.
     */
    public function deleted(BoatPayment|BoatRefund|BoatBooking $model): void
    {
        if ($model instanceof BoatBooking) {
            return;
        }

        $this->sync($this->bookingFor($model));
    }

    /**
     * Record a succeeded or failed payment once.
     */
    private function logPayment(BoatPayment $payment): void
    {
        if (! in_array($payment->status, ['succeeded', 'failed'], true)) {
            return;
        }

        if (! $payment->wasRecentlyCreated && ! $payment->wasChanged('status')) {
            return;
        }

        $this->history->payment($payment->booking, $payment);
    }

    /**
     * Persist the derived payment status for the booking.
     */
    private function sync(BoatBooking $booking): void
    {
        $booking->load(['payments.refunds']);
        $status = $this->statusFor($booking);

        if ($booking->payment_status !== $status) {
            $booking->forceFill(['payment_status' => $status])->saveQuietly();
        }
    }

    /**
     * Resolve payment_status from booking status, payments and refunds.
     */
    private function statusFor(BoatBooking $booking): string
    {
        if ($booking->booking_status === 'payment_unresolved') {
            return 'examination_required';
        }

        $payments = $booking->payments;
        $paid = (float) $payments->where('status', 'succeeded')->sum('amount');
        $refunds = $payments->flatMap(fn (BoatPayment $payment) => $payment->refunds);
        $refunded = (float) $refunds->where('status', 'succeeded')->sum('amount');

        return match (true) {
            $refunds->contains(fn (BoatRefund $refund): bool => $refund->status === 'pending') => 'refund_pending',
            $refunded > 0 && $refunded >= $paid => 'refunded',
            $refunded > 0 => 'partially_refunded',
            $paid > 0 => 'paid',
            $payments->contains(fn (BoatPayment $payment): bool => $payment->status === 'failed') => 'failed',
            default => 'pending',
        };
    }

    /**
     * Resolve the booking that owns the changed model.
     */
    private function bookingFor(BoatPayment|BoatRefund|BoatBooking $model): BoatBooking
    {
        return match (true) {
            $model instanceof BoatBooking => $model,
            $model instanceof BoatPayment => $model->booking,
            $model instanceof BoatRefund => $model->payment->booking,
        };
    }
}
