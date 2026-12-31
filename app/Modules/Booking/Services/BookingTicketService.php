<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingTicket;
use Illuminate\Support\Facades\DB;

class BookingTicketService
{
    /**
     * Issue a boarding ticket for a booking, or return the existing ticket.
     */
    public function issue(BoatBooking $booking): BoatBookingTicket
    {
        return DB::transaction(function () use ($booking): BoatBookingTicket {
            $booking = BoatBooking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->ticket !== null) {
                return $booking->ticket;
            }

            return $booking->ticket()->create([
                'issued_at' => now(),
            ]);
        });
    }
}
