<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingItem;

/**
 * Derive booking presentation and capability state from a loaded booking.
 */
class BookingStateService
{
    /**
     * Whether the booking's status belongs to the given config group.
     */
    public function hasStatus(BoatBooking $booking, string $group): bool
    {
        return in_array($booking->booking_status, config("booking.groups.{$group}"), true);
    }

    /**
     * Derived fields for an admin list or export row.
     *
     * @return array{
     *     payment_status: string,
     *     entry_status: string,
     *     needs_attention: bool,
     *     guests: int,
     *     deposit_paid: float,
     *     balance_due: float|null
     * }
     */
    public function listState(BoatBooking $booking): array
    {
        $paymentStatus = $booking->payment_status;
        $closed = $this->hasStatus($booking, 'closed');

        return [
            'payment_status' => $paymentStatus,
            'entry_status' => $this->entryStatus($booking),
            'needs_attention' => ! $closed
                && in_array($paymentStatus, config('booking.groups.unresolved_payment'), true),
            'guests' => $this->guestCount($booking),
            'deposit_paid' => $this->depositPaid($booking),
            'balance_due' => $closed ? null : $this->balanceDue($booking),
        ];
    }

    /**
     * Current check-in that has not been undone.
     */
    public function activeCheckIn(BoatBooking $booking): ?BoatBookingCheckIn
    {
        return $booking->checkIns->first(
            fn (BoatBookingCheckIn $checkIn): bool => $checkIn->undone_at === null,
        );
    }

    /**
     * Derive entry status from loaded check-ins.
     */
    public function entryStatus(BoatBooking $booking): string
    {
        return match (true) {
            $booking->booking_status === 'cancelled' => 'none',
            $this->activeCheckIn($booking) !== null => 'checked_in',
            default => 'not_checked_in',
        };
    }

    /**
     * Guests still on the booking from loaded items.
     */
    public function guestCount(BoatBooking $booking): int
    {
        return $this->remainingUnits($booking);
    }

    /**
     * Seats still taken from loaded items.
     */
    public function seatCount(BoatBooking $booking): int
    {
        return $this->remainingUnits($booking, seatsOnly: true);
    }

    /**
     * Succeeded deposit total from loaded payments.
     */
    public function depositPaid(BoatBooking $booking): float
    {
        return (float) $booking->payments
            ->where('status', 'succeeded')
            ->where('payment_type', 'deposit')
            ->sum('amount');
    }

    /**
     * Amount still due when the booking is open.
     */
    public function balanceDue(BoatBooking $booking): float
    {
        $paid = (float) $booking->payments->where('status', 'succeeded')->sum('amount');

        return max(0.0, round((float) $booking->total_amount - $paid, 2));
    }

    /**
     * Units still on the booking, optionally limited to seat-consuming items.
     */
    private function remainingUnits(BoatBooking $booking, bool $seatsOnly = false): int
    {
        return (int) $booking->items
            ->when($seatsOnly, fn ($items) => $items->filter(
                fn (BoatBookingItem $item): bool => (bool) $item->consumes_seat_snapshot,
            ))
            ->sum(fn (BoatBookingItem $item): int => $item->quantity - $item->cancelled_quantity);
    }
}
