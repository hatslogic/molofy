<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Enums\CancellationSource;
use App\Modules\Booking\Enums\PaymentStatus;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Core\Support\Money;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;
use Illuminate\Support\Collection;

/**
 * Derive booking presentation and capability state from a loaded booking.
 */
class BookingStateService
{
    /**
     * Whether the booking's status belongs to the given status group.
     */
    public function hasStatus(BoatBooking $booking, string $group): bool
    {
        $statuses = match ($group) {
            'cancellable' => BookingStatus::cancellable(),
            'movable' => BookingStatus::movable(),
            'confirmed' => BookingStatus::confirmed(),
            'closed' => BookingStatus::closed(),
            default => [],
        };

        return in_array($booking->booking_status, $statuses, true);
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
                && in_array($paymentStatus, PaymentStatus::unresolved(), true),
            'guests' => $this->guestCount($booking),
            'deposit_paid' => $this->depositPaid($booking),
            'balance_due' => $closed ? null : $this->balanceDue($booking),
        ];
    }

    /**
     * Whether the booking's status belongs to the given config group.
     */
    // public function hasStatus(BoatBooking $booking, string $group): bool
    // {
    //     return in_array($booking->booking_status, config("booking.groups.{$group}"), true);
    // }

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
        $paid = Money::zero();

        foreach ($booking->payments->where('status', 'succeeded')->where('payment_type', 'deposit') as $payment) {
            $paid = $paid->add(Money::fromDecimal($payment->amount));
        }

        return $paid->toFloat();
    }

    /**
     * Queued and paid-out refund total from loaded payments.
     */
    public function refundAmount(BoatBooking $booking): float
    {
        $refunded = Money::zero();

        foreach ($this->refunds($booking) as $refund) {
            $refunded = $refunded->add(Money::fromDecimal($refund->amount));
        }

        return $refunded->toFloat();
    }

    /**
     * Booking status, replaced by a refund state when a cancelled booking was refunded.
     */
    public function displayStatus(BoatBooking $booking): string
    {
        $refunds = $this->refunds($booking);

        if ($booking->booking_status !== BookingStatus::Cancelled->value || $refunds->isEmpty()) {
            return $booking->booking_status;
        }

        $weather = $refunds->contains(
            fn (BoatRefund $refund): bool => $refund->cancellation?->cancellation_source === CancellationSource::Weather->value,
        );

        return match (true) {
            $weather => 'refunded_weather',
            $refunds->contains('status', 'pending') => PaymentStatus::RefundPending->value,
            $this->refundAmount($booking) < $this->depositPaid($booking) => PaymentStatus::PartiallyRefunded->value,
            default => PaymentStatus::Refunded->value,
        };
    }

    /**
     * Amount still due when the booking is open.
     */
    public function balanceDue(BoatBooking $booking): float
    {
        $paid = Money::zero();

        foreach ($booking->payments->where('status', 'succeeded') as $payment) {
            $paid = $paid->add(Money::fromDecimal($payment->amount));
        }

        return Money::fromDecimal($booking->total_amount)->subtract($paid)->nonNegative()->toFloat();
    }

    /**
     * Queued and paid-out refunds from loaded payments.
     *
     * @return Collection<int, BoatRefund>
     */
    private function refunds(BoatBooking $booking): Collection
    {
        return $booking->payments
            ->flatMap(fn (BoatPayment $payment): Collection => $payment->refunds)
            ->whereIn('status', BoatRefund::ACTIVE)
            ->values();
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
