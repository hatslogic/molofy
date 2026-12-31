<?php

namespace App\Modules\Booking\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Payments\Models\BoatRefund;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BoatBookingCancellation extends Model
{
    protected $fillable = [
        'booking_id',
        'cancellation_type',
        'departure_id',
        'cancelled_by',
        'cancellation_source',
        'reason',
        'within_free_period',
        'cancelled_amount',
        'cancelled_deposit',
        'cancelled_balance',
        'refundable_amount',
        'idempotency_key',
        'seats_released_at',
    ];

    protected function casts(): array
    {
        return [
            'within_free_period' => 'boolean',
            'cancelled_amount' => 'decimal:2',
            'cancelled_deposit' => 'decimal:2',
            'cancelled_balance' => 'decimal:2',
            'refundable_amount' => 'decimal:2',
            'seats_released_at' => 'datetime',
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

    /** @return BelongsTo<User, $this> */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** @return HasMany<BoatBookingCancellationItem, $this> */
    public function cancellationItems(): HasMany
    {
        return $this->hasMany(BoatBookingCancellationItem::class, 'cancellation_id');
    }

    /** @return HasMany<BoatRefund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(BoatRefund::class, 'cancellation_id');
    }
}
