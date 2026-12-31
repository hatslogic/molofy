<?php

namespace App\Modules\Setting\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Core\Concerns\LogsModelActivity;
use App\Modules\Experience\Models\BoatExperience;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Support\LogOptions;

class BoatDepositSetting extends Model
{
    use LogsModelActivity;

    protected $fillable = [
        'scope_type',
        'boat_id',
        'experience_id',
        'rule_type',
        'percentage',
        'fixed_amount',
        'effective_from',
        'effective_to',
        'updated_by',
    ];

    /**
     * Get the attribute casts for the model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:2',
            'fixed_amount' => 'decimal:2',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
        ];
    }

    /**
     * Configure which deposit attributes are written to the activity log.
     *
     * @return LogOptions Activity log options for this model.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('boat_deposit_setting')
            ->logOnly([
                'scope_type',
                'boat_id',
                'experience_id',
                'rule_type',
                'percentage',
                'fixed_amount',
                'updated_by',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the boat this deposit setting applies to.
     *
     * @return BelongsTo<Boat, $this>
     */
    public function boat(): BelongsTo
    {
        return $this->belongsTo(Boat::class);
    }

    /**
     * Get the experience this deposit setting applies to.
     *
     * @return BelongsTo<BoatExperience, $this>
     */
    public function experience(): BelongsTo
    {
        return $this->belongsTo(BoatExperience::class, 'experience_id');
    }

    /**
     * Get the user who last updated this deposit setting.
     *
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
