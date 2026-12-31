<?php

namespace App\Modules\Experience\Models;

use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Experience\Database\Factories\BoatExperienceCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[UseFactory(BoatExperienceCategoryFactory::class)]
class BoatExperienceCategory extends Model
{
    /** @use HasFactory<BoatExperienceCategoryFactory> */
    use HasFactory;

    use HasTranslations;

    protected $fillable = [
        'experience_id',
        'code',
        'name',
        'min_age',
        'max_age',
        'consumes_seat',
        'base_price',
        'is_active',
        'sort_order',
    ];

    /** @var list<string> */
    public array $translatable = [
        'name',
    ];

    protected function casts(): array
    {
        return [
            'consumes_seat' => 'boolean',
            'base_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<BoatExperience, $this> */
    public function experience(): BelongsTo
    {
        return $this->belongsTo(BoatExperience::class, 'experience_id');
    }

    /** @return HasMany<BoatCategoryPrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(BoatCategoryPrice::class, 'experience_category_id');
    }

    /** @return HasMany<BoatBookingItem, $this> */
    public function bookingItems(): HasMany
    {
        return $this->hasMany(BoatBookingItem::class, 'experience_category_id');
    }
}
