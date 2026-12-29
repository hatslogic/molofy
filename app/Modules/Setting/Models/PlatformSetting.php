<?php

namespace App\Modules\Setting\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Core\Concerns\LogsModelActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $key
 * @property mixed $value
 * @property int|null $updated_by
 * @property Carbon|null $updated_at
 */
class PlatformSetting extends Model
{
    use LogsModelActivity;

    public $timestamps = false;

    protected $fillable = [
        'key',
        'value',
        'updated_by',
        'updated_at',
    ];

    public const BOOKING_CUTOFF_DAYS_BEFORE = 'booking_cutoff_days_before';

    public const BOOKING_CUTOFF_TIME = 'booking_cutoff_time';

    public const BOOKING_CUTOFF_TIMEZONE = 'booking_cutoff_timezone';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the user who last updated this platform setting.
     *
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
