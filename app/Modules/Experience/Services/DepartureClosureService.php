<?php

namespace App\Modules\Experience\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Payments\Models\BoatRefund;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DepartureClosureService
{
    /** @var list<string> Booking statuses that still hold seats and can be cancelled. */
    private const ACTIVE_BOOKING_STATUSES = ['confirmed', 'partially_cancelled'];

    /**
     * Close a departure and optionally cancel its confirmed bookings with a full deposit refund.
     *
     * Refunds are recorded as pending because no payment gateway is connected yet.
     *
     * @param  BoatDeparture  $departure  The departure to close.
     * @param  bool  $cancelBookings  Whether to cancel and refund the confirmed bookings.
     * @param  string  $reason  The reason entered by the administrator, stored on the departure and its cancellations.
     * @param  User  $user  The administrator closing the departure.
     *
     * @throws ValidationException When the departure is not open, its date has been reached, or cancel and refund is requested after a check-in.
     */
    public function close(BoatDeparture $departure, bool $cancelBookings, string $reason, User $user): void
    {
        DB::transaction(function () use ($departure, $cancelBookings, $reason, $user): void {
            $locked = BoatDeparture::query()->lockForUpdate()->findOrFail($departure->id);

            if ($locked->status !== 'open') {
                throw ValidationException::withMessages([
                    'cancel_bookings' => __('Only open departures can be closed.'),
                ]);
            }

            if ($locked->dateReached()) {
                throw ValidationException::withMessages([
                    'cancel_bookings' => __('This departure cannot be closed once the departure date is reached.'),
                ]);
            }

            if ($cancelBookings) {
                $this->ensureBookingsCanBeCancelled($locked);

                $bookings = BoatBooking::query()
                    ->with(['items', 'payments'])
                    ->where('departure_id', $locked->id)
                    ->whereIn('booking_status', config('booking.groups.seat_taking'))
                    ->lockForUpdate()
                    ->get();

                foreach ($bookings as $booking) {
                    if (! in_array($booking->booking_status, self::ACTIVE_BOOKING_STATUSES, true)) {
                        continue;
                    }

                    $this->cancelBooking($booking, $reason, $user);
                }
            }

            $locked->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closure_reason' => $reason,
            ]);
        });
    }

    /**
     * Reopen a closed departure so guests can book its remaining seats again.
     *
     * Bookings cancelled while closing stay cancelled.
     *
     * @param  BoatDeparture  $departure  The departure to reopen.
     *
     * @throws ValidationException When the departure is not closed, or its date has been reached.
     */
    public function reopen(BoatDeparture $departure): void
    {
        DB::transaction(function () use ($departure): void {
            $locked = BoatDeparture::query()->lockForUpdate()->findOrFail($departure->id);

            if ($locked->status !== 'closed') {
                throw ValidationException::withMessages([
                    'departure' => __('Only closed departures can be reopened.'),
                ]);
            }

            if ($locked->dateReached()) {
                throw ValidationException::withMessages([
                    'departure' => __('This departure cannot be reopened once the departure date is reached.'),
                ]);
            }

            $locked->update(['status' => 'open', 'closed_at' => null, 'closure_reason' => null]);
        });
    }

    /**
     * Reject cancel and refund once a guest is checked in.
     *
     * @param  BoatDeparture  $departure  The locked departure being closed.
     *
     * @throws ValidationException When bookings can no longer be cancelled from the close form.
     */
    private function ensureBookingsCanBeCancelled(BoatDeparture $departure): void
    {
        $checkedIn = BoatBookingCheckIn::query()
            ->where('departure_id', $departure->id)
            ->whereNull('undone_at')
            ->exists();

        if ($checkedIn) {
            throw ValidationException::withMessages([
                'cancel_bookings' => __('Guests have checked in. Bookings can no longer be cancelled or refunded.'),
            ]);
        }
    }

    /**
     * Cancel every remaining unit of a booking, release its seats and queue the deposit refund.
     *
     * @param  BoatBooking  $booking  Booking loaded with its items and payments.
     * @param  string  $reason  The closure reason, stored on the cancellation and its refunds.
     * @param  User  $user  The administrator cancelling the booking.
     */
    private function cancelBooking(BoatBooking $booking, string $reason, User $user): void
    {
        $lines = [];

        foreach ($booking->items as $item) {
            $remaining = $item->quantity - $item->cancelled_quantity;

            if ($remaining > 0) {
                $amount = $this->cents($item->unit_price) * $remaining;
                $deposit = (int) round($this->cents($item->deposit_allocated) * $remaining / $item->quantity);

                $lines[] = ['item' => $item, 'quantity' => $remaining, 'amount' => $amount, 'deposit' => min($deposit, $amount)];
            }
        }

        $amount = array_sum(array_column($lines, 'amount'));
        $deposit = array_sum(array_column($lines, 'deposit'));

        $cancellation = BoatBookingCancellation::query()->create([
            'booking_id' => $booking->id,
            'cancellation_type' => 'full',
            'departure_id' => $booking->departure_id,
            'cancelled_by' => $user->id,
            'cancellation_source' => 'provider',
            'reason' => $reason,
            'within_free_period' => true,
            'cancelled_amount' => $this->money($amount),
            'cancelled_deposit' => $this->money($deposit),
            'cancelled_balance' => $this->money($amount - $deposit),
            'refundable_amount' => $this->money($deposit),
            'idempotency_key' => "departure-close-{$booking->departure_id}-booking-{$booking->id}",
            'seats_released_at' => now(),
        ]);

        foreach ($lines as $line) {
            $line['item']->update(['cancelled_quantity' => $line['item']->quantity]);

            $cancellation->cancellationItems()->create([
                'booking_item_id' => $line['item']->id,
                'cancelled_quantity' => $line['quantity'],
                'released_seats' => $line['item']->consumes_seat_snapshot ? $line['quantity'] : 0,
                'cancelled_amount' => $this->money($line['amount']),
                'cancelled_deposit' => $this->money($line['deposit']),
                'cancelled_balance' => $this->money($line['amount'] - $line['deposit']),
            ]);
        }

        $booking->update(['booking_status' => 'cancelled', 'cancelled_at' => now()]);

        $this->queueRefunds($booking, $cancellation, $deposit, $reason, $user);
    }

    /**
     * Record pending refunds against the succeeded payments of a booking, up to the refundable deposit.
     *
     * @param  BoatBooking  $booking  Booking loaded with its payments.
     * @param  BoatBookingCancellation  $cancellation  The cancellation being refunded.
     * @param  int  $refundCents  Amount to refund in cents.
     * @param  string  $reason  Reason stored on each refund.
     * @param  User  $user  The administrator initiating the refund.
     */
    private function queueRefunds(BoatBooking $booking, BoatBookingCancellation $cancellation, int $refundCents, string $reason, User $user): void
    {
        foreach ($booking->payments->where('status', 'succeeded') as $payment) {
            $refundable = $this->cents($payment->amount) - $this->cents($payment->refunds()->whereIn('status', ['pending', 'succeeded'])->sum('amount'));
            $cents = min($refundCents, $refundable);

            if ($cents <= 0) {
                continue;
            }

            BoatRefund::query()->create([
                'payment_id' => $payment->id,
                'cancellation_id' => $cancellation->id,
                'idempotency_key' => "departure-close-{$cancellation->id}-payment-{$payment->id}",
                'amount' => $this->money($cents),
                'reason' => $reason,
                'status' => 'pending',
                'initiated_by' => $user->id,
            ]);

            $refundCents -= $cents;
        }
    }

    /**
     * Convert a decimal amount to whole cents.
     *
     * @param  string|float|int  $amount  Decimal amount such as "12.50".
     */
    private function cents(string|float|int $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    /**
     * Format cents as a two-decimal string.
     */
    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
