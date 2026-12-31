<?php

namespace App\Modules\Booking\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\DTOs\CancellationRequest;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Core\Concerns\LogsAudit;
use App\Modules\Core\Support\Money;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cancel remaining tickets, release seats, revoke a full-cancel ticket and queue refunds.
 *
 * Callers must lock the booking inside a database transaction before calling cancel().
 */
final class BookingCanceller
{
    use LogsAudit;

    /**
     * Create a new booking canceller instance.
     */
    public function __construct(
        private BookingStateService $stateService,
        private readonly BookingHistory $history,
    ) {}

    /**
     * Cancel the requested tickets on a locked booking and queue any refund.
     *
     * The refund stays pending until it is paid out manually; no payment provider is called.
     *
     * @throws ValidationException
     */
    public function cancel(BoatBooking $locked, CancellationRequest $req, User $by): BoatBookingCancellation
    {
        $locked->loadMissing(['items', 'payments.refunds', 'cancellations', 'holds']);

        if (! $this->stateService->hasStatus($locked, 'cancellable')) {
            throw ValidationException::withMessages(['reason' => __('This booking can no longer be cancelled.')]);
        }

        $type = $req->type === 'partial' ? 'partial' : 'full';

        if ($type === 'partial' && $locked->cancellations->contains(
            fn (BoatBookingCancellation $existing): bool => $existing->cancellation_type === 'partial',
        )) {
            throw ValidationException::withMessages([
                'cancellation_type' => __('This booking already has a partial cancellation. Cancel the remaining tickets in full.'),
            ]);
        }

        $quantities = $this->resolveCancelQuantities($locked, $type, $req->quantities);
        $cancelledUnits = array_sum($quantities);
        $guestCount = $this->stateService->guestCount($locked);

        if ($cancelledUnits <= 0) {
            throw ValidationException::withMessages(['items' => __('Select at least one ticket to cancel.')]);
        }

        $remainingUnits = $guestCount - $cancelledUnits;

        if ($remainingUnits <= 0) {
            $type = 'full';
            $quantities = $this->resolveCancelQuantities($locked, 'full', []);
        } elseif ($type === 'partial' && $remainingUnits === $guestCount) {
            throw ValidationException::withMessages(['items' => __('Select at least one ticket to cancel.')]);
        }

        $cancelled = $this->sumAmountAndDeposit($locked, $quantities);
        $withinFreePeriod = $locked->free_cancel_until->isFuture();
        $refundable = $withinFreePeriod || in_array($req->source->value, config('booking.always_refunded_sources'), true)
            ? $cancelled['deposit']->min($this->refundableDeposit($locked))
            : Money::zero();

        $cancellation = $locked->cancellations()->create([
            'cancellation_type' => $type,
            'departure_id' => $locked->departure_id,
            'cancelled_by' => $by->id,
            'cancellation_source' => $req->source->value,
            'reason' => $req->reason,
            'within_free_period' => $withinFreePeriod,
            'cancelled_amount' => $cancelled['amount']->toFloat(),
            'cancelled_deposit' => $cancelled['deposit']->toFloat(),
            'cancelled_balance' => $cancelled['amount']->subtract($cancelled['deposit'])->toFloat(),
            'refundable_amount' => $refundable->toFloat(),
            'idempotency_key' => 'booking-cancel:'.$locked->id.':'.Str::uuid(),
            'seats_released_at' => now(),
        ]);

        $releasedSeats = $this->cancelItems($locked, $cancellation, $quantities);
        $this->queueRefunds($locked, $cancellation, $refundable, $by);
        $this->finalizeBookingAfterCancel($locked, $type, $releasedSeats);
        $this->history->cancelled($locked, $cancellation, $by);
        $this->logAction('booking.cancelled', $locked, ['booking_status']);

        return $cancellation;
    }

    /**
     * Resolve how many units of each item to cancel.
     *
     * @param  list<array{id: int, quantity: int}>  $items
     * @return array<int, int>
     *
     * @throws ValidationException
     */
    private function resolveCancelQuantities(BoatBooking $booking, string $type, array $items): array
    {
        $quantities = [];

        foreach ($booking->items as $item) {
            $quantities[$item->id] = $type === 'full' ? $item->quantity - $item->cancelled_quantity : 0;
        }

        if ($type === 'full') {
            return $quantities;
        }

        $seen = [];

        foreach ($items as $row) {
            $id = (int) $row['id'];
            $quantity = (int) $row['quantity'];
            $item = $booking->items->firstWhere('id', $id);
            $remaining = $item === null ? 0 : $item->quantity - $item->cancelled_quantity;

            if (! array_key_exists($id, $quantities) || isset($seen[$id]) || $quantity < 0 || $quantity > $remaining) {
                throw ValidationException::withMessages(['items' => __('Choose a valid quantity for each ticket.')]);
            }

            $seen[$id] = true;
            $quantities[$id] = $quantity;
        }

        return $quantities;
    }

    /**
     * Sum amount and deposit for the given quantities, or for remaining units when omitted.
     *
     * @param  array<int, int>|null  $quantities
     * @return array{amount: Money, deposit: Money}
     */
    private function sumAmountAndDeposit(BoatBooking $booking, ?array $quantities = null): array
    {
        $amount = Money::zero();
        $deposit = Money::zero();

        foreach ($booking->items as $item) {
            $qty = $quantities === null
                ? $item->quantity - $item->cancelled_quantity
                : ($quantities[$item->id] ?? 0);

            $amount = $amount->add(Money::fromDecimal($item->unit_price)->multiply($qty));
            $deposit = $deposit->add($this->depositForQuantity($item, $qty));
        }

        return ['amount' => $amount, 'deposit' => $deposit];
    }

    /**
     * Get the deposit share of the given number of units.
     */
    private function depositForQuantity(BoatBookingItem $item, int $quantity): Money
    {
        return Money::fromDecimal($item->deposit_allocated)->portion($quantity, $item->quantity);
    }

    /**
     * Cancel the requested units and log each item on the cancellation.
     *
     * @param  array<int, int>  $quantities
     */
    private function cancelItems(BoatBooking $booking, BoatBookingCancellation $cancellation, array $quantities): int
    {
        $releasedSeats = 0;

        foreach ($booking->items as $item) {
            $quantity = $quantities[$item->id] ?? 0;

            if ($quantity <= 0) {
                continue;
            }

            $amount = Money::fromDecimal($item->unit_price)->multiply($quantity);
            $deposit = $this->depositForQuantity($item, $quantity);
            $seats = $item->consumes_seat_snapshot ? $quantity : 0;
            $releasedSeats += $seats;

            $cancellation->cancellationItems()->create([
                'booking_item_id' => $item->id,
                'cancelled_quantity' => $quantity,
                'released_seats' => $seats,
                'cancelled_amount' => $amount->toFloat(),
                'cancelled_deposit' => $deposit->toFloat(),
                'cancelled_balance' => $amount->subtract($deposit)->toFloat(),
            ]);

            $item->update(['cancelled_quantity' => $item->cancelled_quantity + $quantity]);
        }

        return $releasedSeats;
    }

    /**
     * Update booking status, amounts, holds and ticket after items are cancelled.
     */
    private function finalizeBookingAfterCancel(BoatBooking $booking, string $type, int $releasedSeats): void
    {
        if ($type === 'full') {
            $booking->holds()->where('status', 'active')->update(['status' => 'released', 'released_at' => now()]);
            $booking->ticket()->whereNull('revoked_at')->update(['revoked_at' => now()]);
            $booking->update(['booking_status' => 'cancelled', 'cancelled_at' => now()]);

            return;
        }

        $this->releaseHeldSeats($booking, $releasedSeats);
        $remaining = $this->sumAmountAndDeposit($booking);

        $booking->update([
            'booking_status' => 'partially_cancelled',
            'total_amount' => $remaining['amount']->toFloat(),
            'deposit_amount' => $remaining['deposit']->toFloat(),
            'balance_amount' => $remaining['amount']->subtract($remaining['deposit'])->toFloat(),
        ]);
    }

    /**
     * Reduce active holds by the seats released in a partial cancellation.
     */
    private function releaseHeldSeats(BoatBooking $booking, int $releasedSeats): void
    {
        $left = $releasedSeats;

        foreach ($booking->holds->where('status', 'active') as $hold) {
            if ($left <= 0) {
                break;
            }

            $taken = min($left, (int) $hold->seat_count);
            $seatCount = (int) $hold->seat_count - $taken;
            $left -= $taken;

            $hold->update($seatCount <= 0
                ? ['seat_count' => 0, 'status' => 'released', 'released_at' => now()]
                : ['seat_count' => $seatCount]);
        }
    }

    /**
     * Get the paid deposit that has not been refunded (or queued for refund) yet.
     */
    private function refundableDeposit(BoatBooking $booking): Money
    {
        $refundable = Money::zero();

        foreach ($booking->payments->where('status', 'succeeded') as $payment) {
            $refundable = $refundable->add($this->unrefundedAmount($payment));
        }

        return $refundable;
    }

    /**
     * Get what is left of the payment after refunds that are pending or done.
     */
    private function unrefundedAmount(BoatPayment $payment): Money
    {
        $refunded = Money::zero();

        foreach ($payment->refunds->whereIn('status', ['pending', 'succeeded']) as $refund) {
            $refunded = $refunded->add(Money::fromDecimal($refund->amount));
        }

        return Money::fromDecimal($payment->amount)->subtract($refunded)->nonNegative();
    }

    /**
     * Queue pending refunds against the succeeded payments until the refundable amount is covered.
     */
    private function queueRefunds(BoatBooking $booking, BoatBookingCancellation $cancellation, Money $refundable, User $user): void
    {
        $left = $refundable;

        foreach ($booking->payments->where('status', 'succeeded') as $payment) {
            $amount = $left->min($this->unrefundedAmount($payment));

            if (! $amount->isPositive()) {
                continue;
            }

            $refund = BoatRefund::query()->create([
                'payment_id' => $payment->id,
                'cancellation_id' => $cancellation->id,
                'idempotency_key' => 'booking-refund:'.$cancellation->id.':'.$payment->id,
                'amount' => $amount->toFloat(),
                'reason' => $cancellation->reason,
                'status' => 'pending',
                'initiated_by' => $user->id,
            ]);
            $this->history->refund($booking, $refund, $user);

            $left = $left->subtract($amount);
        }
    }
}
