<?php

namespace App\Modules\Setting\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Core\Concerns\LogsModelActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoatCancellationSetting extends Model
{
    use LogsModelActivity;

    protected $fillable = [
        'scope_type',
        'boat_id',
        'experience_id',
        'free_cancellation_hours',
        'effective_from',
        'effective_to',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
        ];
    }

    /**
     * Limit the query to the open-ended global setting.
     *
     * @param  Builder<BoatCancellationSetting>  $query
     * @return Builder<BoatCancellationSetting>
     */
    public function scopeActiveGlobal(Builder $query): Builder
    {
        return $query->where('scope_type', 'global')->whereNull('effective_to');
    }

    /**
     * Get the user who last updated this cancellation setting.
     *
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
