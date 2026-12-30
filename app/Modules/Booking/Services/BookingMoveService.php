<?php

namespace App\Modules\Booking\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Experience\Models\BoatDeparture;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for moving a booking to another departure.
 */
class BookingMoveService
{
    /**
     * Create a new booking move service instance.
     */
    public function __construct(
        private BookingStateService $stateService,
        private readonly SeatInventory $seatInventory,
        private readonly BookingHistory $history,
    ) {}

    /**
     * Move the booking to the given departure, record the move and save the optional internal note.
     *
     * @throws ValidationException
     */
    public function move(BoatBooking $booking, int $departureId, string $reason, User $user, ?string $note = null): void
    {
        DB::transaction(function () use ($booking, $departureId, $reason, $user, $note): void {
            $booking = BoatBooking::query()
                ->with(['departure', 'items', 'checkIns'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (! $this->stateService->hasStatus($booking, 'movable') || $this->stateService->activeCheckIn($booking) !== null) {
                throw ValidationException::withMessages(['departure_id' => __('This booking cannot be moved.')]);
            }

            $target = BoatDeparture::query()->lockForUpdate()->findOrFail($departureId);
            $this->assertValidTarget($booking, $target);

            $oldDepartureId = $booking->departure_id;
            $seatCount = $this->stateService->seatCount($booking);

            $booking->update(['departure_id' => $target->id]);
            $booking->holds()->where('status', 'active')->update(['departure_id' => $target->id]);
            $move = $booking->moves()->create([
                'old_departure_id' => $oldDepartureId,
                'new_departure_id' => $target->id,
                'seat_count' => $seatCount,
                'reason' => $reason,
                'moved_by' => $user->id,
            ]);
            $this->history->moved($booking, $move, $user);

            if (filled($note)) {
                $booking->notes()->create(['user_id' => $user->id, 'note' => $note]);
                $this->history->record($booking, 'note', $user, ['note' => $note]);
            }
        });
    }

    /**
     * Ensure the target departure can take the booking.
     *
     * @throws ValidationException
     */
    private function assertValidTarget(BoatBooking $booking, BoatDeparture $target): void
    {
        $isValid = $target->id !== $booking->departure_id
            && $target->experience_id === $booking->departure->experience_id
            && $target->status === 'open'
            && $target->departure_at->isFuture();

        if (! $isValid) {
            throw ValidationException::withMessages([
                'departure_id' => __('Choose an open, upcoming departure of the same experience.'),
            ]);
        }

        if ($this->seatInventory->remaining($target) < $this->stateService->seatCount($booking)) {
            throw ValidationException::withMessages([
                'departure_id' => __('The selected departure does not have enough free seats.'),
            ]);
        }
    }
}
