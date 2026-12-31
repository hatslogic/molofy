<?php

namespace App\Modules\Boat\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

class BoatAmenityCatalog extends Model
{
    use HasTranslations;

    protected $table = 'boat_amenities_catalog';

    protected $fillable = [
        'code',
        'name',
        'icon',
        'is_active',
    ];

    /** @var list<string> */
    public array $translatable = [
        'name',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Boat, $this> */
    public function boats(): BelongsToMany
    {
        return $this->belongsToMany(
            Boat::class,
            'boat_amenities',
            'amenity_id',
            'boat_id',
        );
    }
}
