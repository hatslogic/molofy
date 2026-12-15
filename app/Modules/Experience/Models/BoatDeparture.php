<?php

namespace App\Modules\Experience\Models;

use App\Modules\Boat\Models\Boat;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingMove;
use App\Modules\Experience\Database\Factories\BoatDepartureFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $departure_at
 * @property Carbon $return_at
 */
#[UseFactory(BoatDepartureFactory::class)]
class BoatDeparture extends Model
{
    /** @use HasFactory<BoatDepartureFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'departure_at' => 'datetime',
            'return_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BoatExperience, $this> */
    public function experience(): BelongsTo
    {
        return $this->belongsTo(BoatExperience::class, 'experience_id');
    }

    /** @return BelongsTo<Boat, $this> */
    public function boat(): BelongsTo
    {
        return $this->belongsTo(Boat::class);
    }

    /** @return HasMany<BoatBooking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(BoatBooking::class, 'departure_id');
    }

    /** @return HasMany<BoatBookingHold, $this> */
    public function holds(): HasMany
    {
        return $this->hasMany(BoatBookingHold::class, 'departure_id');
    }

    /** @return HasMany<BoatBookingCancellation, $this> */
    public function cancellations(): HasMany
    {
        return $this->hasMany(BoatBookingCancellation::class, 'departure_id');
    }

    /** @return HasMany<BoatBookingCheckIn, $this> */
    public function checkIns(): HasMany
    {
        return $this->hasMany(BoatBookingCheckIn::class, 'departure_id');
    }

    /** @return HasMany<BoatBookingMove, $this> */
    public function movesFrom(): HasMany
    {
        return $this->hasMany(BoatBookingMove::class, 'old_departure_id');
    }

    /** @return HasMany<BoatBookingMove, $this> */
    public function movesTo(): HasMany
    {
        return $this->hasMany(BoatBookingMove::class, 'new_departure_id');
    }
}
