<?php

namespace App\Modules\Booking\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $booking_id
 * @property int $ticket_version
 * @property Carbon $issued_at
 * @property Carbon|null $revoked_at
 */
class BoatBookingTicket extends Model
{
    protected $fillable = [
        'booking_id',
        'ticket_version',
        'pdf_storage_path',
        'issued_at',
        'revoked_at',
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
