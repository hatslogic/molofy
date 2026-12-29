<?php

namespace App\Modules\Experience\Models;

use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Database\Factories\BoatExperienceFactory;
use App\Modules\Setting\Models\BoatDepositSetting;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[UseFactory(BoatExperienceFactory::class)]
class BoatExperience extends Model
{
    /** @use HasFactory<BoatExperienceFactory> */
    use HasFactory;

    use HasTranslations;

    protected $fillable = [
        'boat_id',
        'internal_code',
        'slug',
        'title',
        'short_description',
        'description',
        'participation_requirements',
        'practical_arrival_information',
        'meta_title',
        'meta_description',
        'booking_type',
        'experience_type_id',
        'duration_minutes',
        'default_departure_time',
        'default_return_time',
        'min_tickets',
        'max_tickets',
        'is_active',
        'sort_order',
    ];

    /** @var list<string> */
    public array $translatable = [
        'title',
        'short_description',
        'description',
        'participation_requirements',
        'practical_arrival_information',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Limit experiences to those that are active.
     *
     * @param  Builder<BoatExperience>  $query
     * @return Builder<BoatExperience>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @return BelongsTo<Boat, $this> */
    public function boat(): BelongsTo
    {
        return $this->belongsTo(Boat::class);
    }

    /** @return BelongsTo<BoatExperienceType, $this> */
    public function experienceType(): BelongsTo
    {
        return $this->belongsTo(BoatExperienceType::class, 'experience_type_id');
    }

    /** @return HasMany<BoatExperienceItinerary, $this> */
    public function itineraries(): HasMany
    {
        return $this->hasMany(BoatExperienceItinerary::class, 'experience_id')->orderBy('sort_order');
    }

    /** @return HasMany<BoatExperienceListItem, $this> */
    public function includedItems(): HasMany
    {
        return $this->hasMany(BoatExperienceListItem::class, 'experience_id')
            ->where('list_type', BoatExperienceListItem::TYPE_INCLUDED)
            ->orderBy('sort_order');
    }

    /** @return HasMany<BoatExperienceListItem, $this> */
    public function bringItems(): HasMany
    {
        return $this->hasMany(BoatExperienceListItem::class, 'experience_id')
            ->where('list_type', BoatExperienceListItem::TYPE_BRING)
            ->orderBy('sort_order');
    }

    /** @return HasMany<BoatExperienceImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(BoatExperienceImage::class, 'experience_id');
    }

    /** @return HasMany<BoatExperienceCategory, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(BoatExperienceCategory::class, 'experience_id');
    }

    /** @return HasMany<BoatDepositSetting, $this> */
    public function depositSettings(): HasMany
    {
        return $this->hasMany(BoatDepositSetting::class, 'experience_id');
    }

    /** @return HasMany<BoatDeparture, $this> */
    public function departures(): HasMany
    {
        return $this->hasMany(BoatDeparture::class, 'experience_id');
    }
}
