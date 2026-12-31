<?php

namespace App\Modules\Boat\Models;

use App\Modules\Boat\Database\Factories\BoatTypeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[UseFactory(BoatTypeFactory::class)]
class BoatType extends Model
{
    /** @use HasFactory<BoatTypeFactory> */
    use HasFactory;

    use HasTranslations;

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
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

    /** @return HasMany<Boat, $this> */
    public function boats(): HasMany
    {
        return $this->hasMany(Boat::class);
    }
}
