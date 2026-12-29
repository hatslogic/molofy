<?php

namespace App\Modules\Payments\Models;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Observers\BookingPaymentStatusObserver;
use App\Modules\Payments\Database\Factories\BoatPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $paid_at
 */
#[ObservedBy(BookingPaymentStatusObserver::class)]
#[UseFactory(BoatPaymentFactory::class)]
class BoatPayment extends Model
{
    /** @use HasFactory<BoatPaymentFactory> */
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'payment_provider',
        'payment_type',
        'external_payment_id',
        'external_charge_id',
        'idempotency_key',
        'amount',
        'currency',
        'status',
        'failure_reason',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BoatBooking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(BoatBooking::class, 'booking_id');
    }

    /** @return HasMany<BoatRefund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(BoatRefund::class, 'payment_id');
    }
}
