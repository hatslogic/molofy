<?php

namespace App\Modules\Experience\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class BoatExperienceImage extends Model
{
    use HasTranslations;

    protected $fillable = [
        'experience_id',
        'file_path',
        'alt_text',
        'is_primary',
        'is_public',
        'sort_order',
    ];

    /** @var list<string> */
    public array $translatable = [
        'alt_text',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    /** @return BelongsTo<BoatExperience, $this> */
    public function experience(): BelongsTo
    {
        return $this->belongsTo(BoatExperience::class, 'experience_id');
    }
}
