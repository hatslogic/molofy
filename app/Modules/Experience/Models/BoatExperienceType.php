<?php

namespace App\Modules\Experience\Models;

use App\Modules\Experience\Database\Factories\BoatExperienceTypeFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[UseFactory(BoatExperienceTypeFactory::class)]
class BoatExperienceType extends Model
{
    /** @use HasFactory<BoatExperienceTypeFactory> */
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

    /** @return HasMany<BoatExperience, $this> */
    public function experiences(): HasMany
    {
        return $this->hasMany(BoatExperience::class, 'experience_type_id');
    }
}
