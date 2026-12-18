<?php

namespace App\Modules\Provider\Repositories;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCheckIn;

/**
 * Data access for operator portal booking lookup and check-in.
 */
class OperatorCheckInRepository
{
    /**
     * Find a booking by reference, optionally locking the row.
     */
    public function findByReference(string $reference, bool $lock = false): ?BoatBooking
    {
        $query = BoatBooking::query()
            ->with([
                'contactDetail',
                'items',
                'checkIns',
                'departure.boat',
                'departure.experience',
            ])
            ->where('booking_reference', $reference);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * Persist a booking check-in record.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): BoatBookingCheckIn
    {
        return BoatBookingCheckIn::query()->create($attributes);
    }
}
