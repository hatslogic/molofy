<?php

namespace App\Modules\Booking\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Experience\Models\BoatDeparture;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoatBookingMove extends Model
{
    protected $fillable = [
        'booking_id',
        'old_departure_id',
        'new_departure_id',
        'seat_count',
        'reason',
        'moved_by',
    ];

    /** @return BelongsTo<BoatBooking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(BoatBooking::class, 'booking_id');
    }

    /** @return BelongsTo<BoatDeparture, $this> */
    public function oldDeparture(): BelongsTo
    {
        return $this->belongsTo(BoatDeparture::class, 'old_departure_id');
    }

    /** @return BelongsTo<BoatDeparture, $this> */
    public function newDeparture(): BelongsTo
    {
        return $this->belongsTo(BoatDeparture::class, 'new_departure_id');
    }

    /** @return BelongsTo<User, $this> */
    public function movedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by');
    }
}
