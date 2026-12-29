<?php

namespace App\Modules\Boat\Models;

use App\Modules\Boat\Database\Factories\BoatFactory;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Provider\Models\Provider;
use App\Modules\Setting\Models\BoatDepositSetting;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

#[UseFactory(BoatFactory::class)]
class Boat extends Model
{
    /** @use HasFactory<BoatFactory> */
    use HasFactory;

    use HasTranslations;

    protected $fillable = [
        'provider_id',
        'name',
        'boat_type_id',
        'max_capacity',
        'online_seat_limit',
        'length_meters',
        'width_meters',
        'cabin_count',
        'home_port',
        'description',
        'general_departure_area',
        'meeting_instructions',
        'exact_meeting_point',
        'meeting_latitude',
        'meeting_longitude',
        'skipper_name',
        'skipper_phone',
        'onboard_languages',
        'skipper_included',
        'pets_allowed',
        'timezone',
        'is_active',
        'base_price',
        'currency',
        'deposit',
    ];

    /** @var list<string> */
    public array $translatable = [
        'name',
        'home_port',
        'description',
        'general_departure_area',
        'meeting_instructions',
        'exact_meeting_point',
    ];

    protected function casts(): array
    {
        return [
            'onboard_languages' => 'array',
            'pets_allowed' => 'boolean',
            'skipper_included' => 'boolean',
            'is_active' => 'boolean',
            'length_meters' => 'decimal:2',
            'width_meters' => 'decimal:2',
            'meeting_latitude' => 'decimal:6',
            'meeting_longitude' => 'decimal:6',
        ];
    }

    /**
     * Limit boats to those that are active.
     *
     * @param  Builder<Boat>  $query
     * @return Builder<Boat>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @return BelongsTo<Provider, $this> */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return BelongsTo<BoatType, $this> */
    public function boatType(): BelongsTo
    {
        return $this->belongsTo(BoatType::class);
    }

    /** @return HasMany<BoatImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(BoatImage::class);
    }

    /** @return BelongsToMany<BoatAmenityCatalog, $this> */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(
            BoatAmenityCatalog::class,
            'boat_amenities',
            'boat_id',
            'amenity_id',
        );
    }

    /** @return HasMany<BoatExperience, $this> */
    public function experiences(): HasMany
    {
        return $this->hasMany(BoatExperience::class);
    }

    /** @return HasMany<BoatDeparture, $this> */
    public function departures(): HasMany
    {
        return $this->hasMany(BoatDeparture::class);
    }

    /** @return HasMany<BoatDepositSetting, $this> */
    public function depositSettings(): HasMany
    {
        return $this->hasMany(BoatDepositSetting::class);
    }
}
