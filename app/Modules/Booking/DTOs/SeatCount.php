<?php

namespace App\Modules\Booking\DTOs;

/**
 * Seat occupancy for one departure.
 */
final readonly class SeatCount
{
    /**
     * Create a seat count snapshot.
     */
    public function __construct(
        public int $limit,
        public int $booked,
        public int $held,
        public int $checkedIn,
        public int $remaining,
    ) {}
}
