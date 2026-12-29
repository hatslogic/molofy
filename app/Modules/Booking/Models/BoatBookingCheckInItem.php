<?php

namespace App\Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A per-category boarded quantity stored on a booking check-in.
 */
class BoatBookingCheckInItem extends Model
{
    protected $fillable = [
        'check_in_id',
        'booking_item_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<BoatBookingCheckIn, $this> */
    public function checkIn(): BelongsTo
    {
        return $this->belongsTo(BoatBookingCheckIn::class, 'check_in_id');
    }

    /** @return BelongsTo<BoatBookingItem, $this> */
    public function bookingItem(): BelongsTo
    {
        return $this->belongsTo(BoatBookingItem::class, 'booking_item_id');
    }
}
