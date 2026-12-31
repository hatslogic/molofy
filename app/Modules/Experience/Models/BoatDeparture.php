<?php

namespace App\Modules\Experience\Models;

use App\Modules\Boat\Models\Boat;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingMove;
use App\Modules\Core\Concerns\LogsModelActivity;
use App\Modules\Experience\Database\Factories\BoatDepartureFactory;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $departure_at
 * @property Carbon $return_at
 * @property Carbon|null $closed_at
 */
#[UseFactory(BoatDepartureFactory::class)]
class BoatDeparture extends Model
{
    /** @use HasFactory<BoatDepartureFactory> */
    use HasFactory;

    /** Records changes to a departure, such as its seat limit and status, in the activity log. */
    use LogsModelActivity;

    protected $fillable = [
        'experience_id',
        'boat_id',
        'departure_at',
        'return_at',
        'physical_capacity',
        'seat_limit',
        'status',
        'closure_reason',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'departure_at' => 'datetime',
            'return_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Whether the departure date has been reached in the boat timezone.
     */
    public function dateReached(): bool
    {
        $this->loadMissing('boat');
        $timezone = (string) ($this->boat?->timezone ?: config('app.timezone'));

        return now($timezone)->toDateString() >= $this->departure_at->copy()->setTimezone($timezone)->toDateString();
    }

    /**
     * Limit departures to those leaving within the given time window.
     *
     * @param  Builder<BoatDeparture>  $query
     * @param  CarbonInterface  $from  Inclusive window start.
     * @param  CarbonInterface  $to  Exclusive window end.
     * @return Builder<BoatDeparture>
     */
    public function scopeDepartingBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query
            ->where('departure_at', '>=', $from->copy()->setTimezone(config('app.timezone')))
            ->where('departure_at', '<', $to->copy()->setTimezone(config('app.timezone')));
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
