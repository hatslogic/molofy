<?php

namespace App\Modules\Booking\Models;

use App\Modules\Experience\Models\BoatDeparture;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $expires_at
 * @property Carbon|null $released_at
 */
class BoatBookingHold extends Model
{
    protected $fillable = [
        'booking_id',
        'departure_id',
        'seat_count',
        'expires_at',
        'status',
        'released_at',
        'ip_hash',
        'session_hash',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BoatBooking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(BoatBooking::class, 'booking_id');
    }

    /** @return BelongsTo<BoatDeparture, $this> */
    public function departure(): BelongsTo
    {
        return $this->belongsTo(BoatDeparture::class, 'departure_id');
    }
}
