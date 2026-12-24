<?php

namespace App\Modules\Experience\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\DTOs\CancellationRequest;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Enums\CancellationSource;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Services\BookingCanceller;
use App\Modules\Experience\Models\BoatDeparture;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DepartureClosureService
{
    /**
     * Create a new departure closure service instance.
     */
    public function __construct(
        private readonly BookingCanceller $canceller,
    ) {}

    /**
     * Close a departure and optionally cancel its cancellable bookings with a full deposit refund.
     *
     * Refunds are recorded as pending because no payment gateway is connected yet.
     *
     * @param  BoatDeparture  $departure  The departure to close.
     * @param  bool  $cancelBookings  Whether to cancel and refund the cancellable bookings.
     * @param  string  $reason  The reason entered by the administrator, stored on the departure and its cancellations.
     * @param  User  $user  The administrator closing the departure.
     *
     * @throws ValidationException When the departure is not open, its date has been reached, or cancel and refund is requested after a check-in.
     */
    public function close(BoatDeparture $departure, bool $cancelBookings, string $reason, User $user): void
    {
        /** @var list<BoatBooking> $cancelled */
        $cancelled = [];

        DB::transaction(function () use ($departure, $cancelBookings, $reason, $user, &$cancelled): void {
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

                BoatBooking::query()
                    ->with(['items', 'payments.refunds', 'cancellations', 'holds'])
                    ->where('departure_id', $locked->id)
                    ->whereIn('booking_status', BookingStatus::cancellable())
                    ->lockForUpdate()
                    ->get()
                    ->each(function (BoatBooking $booking) use ($reason, $user, &$cancelled): void {
                        $this->canceller->cancel($booking, new CancellationRequest(
                            type: 'full',
                            source: CancellationSource::Provider,
                            reason: $reason,
                        ), $user);

                        $cancelled[] = $booking;
                    });
            }

            $locked->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closure_reason' => $reason,
            ]);
        });

        foreach ($cancelled as $booking) {
            BookingCancelled::dispatch($booking->fresh() ?? $booking);
        }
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
}
