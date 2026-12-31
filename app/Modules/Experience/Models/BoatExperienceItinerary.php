<?php

namespace App\Modules\Experience\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class BoatExperienceItinerary extends Model
{
    use HasTranslations;

    protected $fillable = [
        'experience_id',
        'title',
        'sort_order',
    ];

    /** @var list<string> */
    public array $translatable = [
        'title',
    ];

    /** @return BelongsTo<BoatExperience, $this> */
    public function experience(): BelongsTo
    {
        return $this->belongsTo(BoatExperience::class, 'experience_id');
    }
}
