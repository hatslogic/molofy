<?php

namespace App\Modules\Payments\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Observers\BookingPaymentStatusObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $refunded_at
 */
#[ObservedBy(BookingPaymentStatusObserver::class)]
class BoatRefund extends Model
{
    /**
     * Statuses of refunds that are queued or paid out.
     *
     * @var list<string>
     */
    public const ACTIVE = ['pending', 'succeeded'];

    protected $fillable = [
        'payment_id',
        'cancellation_id',
        'external_refund_id',
        'idempotency_key',
        'amount',
        'reason',
        'status',
        'initiated_by',
        'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'refunded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BoatPayment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(BoatPayment::class, 'payment_id');
    }

    /** @return BelongsTo<BoatBookingCancellation, $this> */
    public function cancellation(): BelongsTo
    {
        return $this->belongsTo(BoatBookingCancellation::class, 'cancellation_id');
    }

    /** @return BelongsTo<User, $this> */
    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }
}
