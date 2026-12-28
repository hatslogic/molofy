<?php

namespace App\Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $booking_id
 * @property string $qr_token_hash
 * @property string $qr_token_encrypted
 * @property int $ticket_version
 * @property Carbon $issued_at
 * @property Carbon|null $revoked_at
 */
class BoatBookingTicket extends Model
{
    protected $guarded = [];

    protected $hidden = [
        'qr_token_hash',
        'qr_token_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BoatBooking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(BoatBooking::class, 'booking_id');
    }
}
