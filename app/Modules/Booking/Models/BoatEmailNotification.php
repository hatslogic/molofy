<?php

namespace App\Modules\Booking\Models;

use App\Modules\Core\Models\EmailTemplate;
use App\Modules\Provider\Models\Provider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $sent_at
 */
class BoatEmailNotification extends Model
{
    protected $fillable = [
        'booking_id',
        'provider_id',
        'recipient_type',
        'recipient_email',
        'template_id',
        'locale',
        'deduplication_key',
        'scheduled_at',
        'sent_at',
        'status',
        'attempt_count',
        'external_message_id',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BoatBooking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(BoatBooking::class, 'booking_id');
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return BelongsTo<EmailTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'template_id');
    }
}
