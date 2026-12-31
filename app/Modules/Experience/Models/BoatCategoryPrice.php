<?php

namespace App\Modules\Experience\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $start_date
 * @property Carbon $end_date
 */
class BoatCategoryPrice extends Model
{
    protected $fillable = [
        'experience_category_id',
        'season_id',
        'period_type',
        'start_date',
        'end_date',
        'price',
        'currency',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'price' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<BoatExperienceCategory, $this> */
    public function experienceCategory(): BelongsTo
    {
        return $this->belongsTo(BoatExperienceCategory::class, 'experience_category_id');
    }

    /** @return BelongsTo<BoatExperienceSeason, $this> */
    public function season(): BelongsTo
    {
        return $this->belongsTo(BoatExperienceSeason::class, 'season_id');
    }
}
