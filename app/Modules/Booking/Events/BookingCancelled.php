<?php

namespace App\Modules\Booking\Events;

use App\Modules\Booking\Models\BoatBooking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired after a booking cancellation has been committed.
 */
class BookingCancelled
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new booking cancelled event.
     */
    public function __construct(
        public BoatBooking $booking,
    ) {}
}
