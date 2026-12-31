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
     * Find a booking by QR token, optionally locking the row.
     */
    public function findByReference(string $reference, bool $lock = false): ?BoatBooking
    {
        $query = BoatBooking::query()
            ->with([
                'contactDetail',
                'items',
                'checkIns.items',
                'departure.boat',
                'departure.experience',
            ])
            ->where('secure_token_hash', hash('sha256', $reference));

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

    /**
     * Persist per-category checked-in quantities for a check-in.
     *
     * @param  list<array{booking_item_id: int, quantity: int}>  $items
     */
    public function createItems(BoatBookingCheckIn $checkIn, array $items): void
    {
        $checkIn->items()->createMany($items);
        $checkIn->load('items');
    }
}
