<?php

namespace App\Modules\Booking\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Provider\Models\Provider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $checked_in_at
 * @property Carbon|null $undone_at
 */
class BoatBookingCheckIn extends Model
{
    protected $fillable = [
        'booking_id',
        'departure_id',
        'provider_id',
        'checked_in_by_user_id',
        'scan_method',
        'guest_count',
        'seat_count',
        'checked_in_at',
        'undone_at',
        'undone_by',
        'undo_reason',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'undone_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BoatBooking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(BoatBooking::class, 'booking_id');
    }

    /** @return HasMany<BoatBookingCheckInItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(BoatBookingCheckInItem::class, 'check_in_id');
    }

    /** @return BelongsTo<BoatDeparture, $this> */
    public function departure(): BelongsTo
    {
        return $this->belongsTo(BoatDeparture::class, 'departure_id');
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return BelongsTo<User, $this> */
    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function undoneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'undone_by');
    }
}
