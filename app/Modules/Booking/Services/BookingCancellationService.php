<?php

namespace App\Modules\Booking\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for cancelling a booking in full or in part and queueing its refund.
 */
class BookingCancellationService
{
    /**
     * Create a new booking cancellation service instance.
     */
    public function __construct(
        private BookingNotificationService $notificationService,
        private BookingStateService $stateService,
    ) {}

    /**
     * Cancel the requested tickets, release seats, queue a pending refund and email the guest.
     *
     * The refund stays pending until it is paid out manually; no payment provider is called.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function cancel(BoatBooking $booking, array $data, User $user): BoatBookingCancellation
    {
        $cancellation = DB::transaction(function () use ($booking, $data, $user): BoatBookingCancellation {
            $booking = BoatBooking::query()
                ->with(['items', 'payments.refunds', 'cancellations', 'holds'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (! $this->stateService->hasStatus($booking, 'cancellable')) {
                throw ValidationException::withMessages(['reason' => __('This booking can no longer be cancelled.')]);
            }

            $type = ($data['cancellation_type'] ?? 'full') === 'partial' ? 'partial' : 'full';

            if ($type === 'partial' && $booking->cancellations->contains(
                fn (BoatBookingCancellation $existing): bool => $existing->cancellation_type === 'partial',
            )) {
                throw ValidationException::withMessages([
                    'cancellation_type' => __('This booking already has a partial cancellation. Cancel the remaining tickets in full.'),
                ]);
            }

            $quantities = $this->resolveCancelQuantities($booking, $type, $data['items'] ?? []);
            $cancelledUnits = array_sum($quantities);
            $guestCount = $this->stateService->guestCount($booking);

            if ($cancelledUnits <= 0) {
                throw ValidationException::withMessages(['items' => __('Select at least one ticket to cancel.')]);
            }

            $remainingUnits = $guestCount - $cancelledUnits;

            if ($remainingUnits <= 0) {
                $type = 'full';
                $quantities = $this->resolveCancelQuantities($booking, 'full', []);
            } elseif ($type === 'partial' && $remainingUnits === $guestCount) {
                throw ValidationException::withMessages(['items' => __('Select at least one ticket to cancel.')]);
            }

            $cancelled = $this->sumAmountAndDeposit($booking, $quantities);
            $withinFreePeriod = $booking->free_cancel_until->isFuture();
            $refundable = $withinFreePeriod || in_array($data['cancellation_source'], config('booking.always_refunded_sources'), true)
                ? min($cancelled['deposit'], $this->refundableDeposit($booking))
                : 0.0;

            $cancellation = $booking->cancellations()->create([
                'cancellation_type' => $type,
                'departure_id' => $booking->departure_id,
                'cancelled_by' => $user->id,
                'cancellation_source' => $data['cancellation_source'],
                'reason' => $data['reason'],
                'within_free_period' => $withinFreePeriod,
                'cancelled_amount' => $cancelled['amount'],
                'cancelled_deposit' => $cancelled['deposit'],
                'cancelled_balance' => round($cancelled['amount'] - $cancelled['deposit'], 2),
                'refundable_amount' => $refundable,
                'idempotency_key' => 'admin-cancel:'.$booking->id.':'.Str::uuid(),
                'seats_released_at' => now(),
            ]);

            $releasedSeats = $this->cancelItems($booking, $cancellation, $quantities);
            $this->queueRefunds($booking, $cancellation, $refundable, $user);
            $this->finalizeBookingAfterCancel($booking, $type, $releasedSeats);

            return $cancellation;
        });

        $this->notificationService->sendCancellation($booking);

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
     * @return array{amount: float, deposit: float}
     */
    private function sumAmountAndDeposit(BoatBooking $booking, ?array $quantities = null): array
    {
        $amount = 0.0;
        $deposit = 0.0;

        foreach ($booking->items as $item) {
            $qty = $quantities === null
                ? $item->quantity - $item->cancelled_quantity
                : ($quantities[$item->id] ?? 0);

            $amount += round($qty * (float) $item->unit_price, 2);
            $deposit += $this->depositForQuantity($item, $qty);
        }

        return ['amount' => round($amount, 2), 'deposit' => round($deposit, 2)];
    }

    /**
     * Get the deposit share of the given number of units.
     */
    private function depositForQuantity(BoatBookingItem $item, int $quantity): float
    {
        if ($item->quantity <= 0 || $quantity <= 0) {
            return 0.0;
        }

        return round((float) $item->deposit_allocated * $quantity / $item->quantity, 2);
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

            $amount = round($quantity * (float) $item->unit_price, 2);
            $deposit = $this->depositForQuantity($item, $quantity);
            $seats = $item->consumes_seat_snapshot ? $quantity : 0;
            $releasedSeats += $seats;

            $cancellation->cancellationItems()->create([
                'booking_item_id' => $item->id,
                'cancelled_quantity' => $quantity,
                'released_seats' => $seats,
                'cancelled_amount' => $amount,
                'cancelled_deposit' => $deposit,
                'cancelled_balance' => round($amount - $deposit, 2),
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
            'total_amount' => $remaining['amount'],
            'deposit_amount' => $remaining['deposit'],
            'balance_amount' => round($remaining['amount'] - $remaining['deposit'], 2),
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
    private function refundableDeposit(BoatBooking $booking): float
    {
        return (float) $booking->payments
            ->where('status', 'succeeded')
            ->sum(fn (BoatPayment $payment): float => $this->unrefundedAmount($payment));
    }

    /**
     * Get what is left of the payment after refunds that are pending or done.
     */
    private function unrefundedAmount(BoatPayment $payment): float
    {
        $refunded = (float) $payment->refunds
            ->whereIn('status', ['pending', 'succeeded'])
            ->sum('amount');

        return max(0.0, (float) $payment->amount - $refunded);
    }

    /**
     * Queue pending refunds against the succeeded payments until the refundable amount is covered.
     */
    private function queueRefunds(BoatBooking $booking, BoatBookingCancellation $cancellation, float $refundable, User $user): void
    {
        $left = $refundable;

        foreach ($booking->payments->where('status', 'succeeded') as $payment) {
            $amount = round(min($left, $this->unrefundedAmount($payment)), 2);

            if ($amount <= 0) {
                continue;
            }

            BoatRefund::query()->create([
                'payment_id' => $payment->id,
                'cancellation_id' => $cancellation->id,
                'idempotency_key' => 'admin-refund:'.$cancellation->id.':'.$payment->id,
                'amount' => $amount,
                'reason' => $cancellation->reason,
                'status' => 'pending',
                'initiated_by' => $user->id,
            ]);

            $left = round($left - $amount, 2);
        }
    }
}
