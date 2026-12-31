<?php

namespace App\Modules\Experience\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class BoatExperienceListItem extends Model
{
    use HasTranslations;

    /** Items shown under "This is included". */
    public const TYPE_INCLUDED = 'included';

    /** Items shown under "You should bring this with you". */
    public const TYPE_BRING = 'bring';

    protected $fillable = [
        'experience_id',
        'list_type',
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
