<?php

namespace App\Modules\Boat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class BoatImage extends Model
{
    use HasTranslations;

    protected $fillable = [
        'boat_id',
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

    /** @return BelongsTo<Boat, $this> */
    public function boat(): BelongsTo
    {
        return $this->belongsTo(Boat::class);
    }
}
