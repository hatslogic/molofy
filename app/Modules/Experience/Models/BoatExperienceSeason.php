<?php

namespace App\Modules\Experience\Models;

use App\Modules\Experience\Database\Factories\BoatExperienceSeasonFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Translatable\HasTranslations;

/**
 * @property Carbon $start_date
 * @property Carbon $end_date
 */
#[UseFactory(BoatExperienceSeasonFactory::class)]
class BoatExperienceSeason extends Model
{
    /** @use HasFactory<BoatExperienceSeasonFactory> */
    use HasFactory;

    use HasTranslations;

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_active',
    ];

    /** @var list<string> */
    public array $translatable = [
        'name',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Limit the query to active seasons.
     *
     * @param  Builder<BoatExperienceSeason>  $query
     * @return Builder<BoatExperienceSeason>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Whether this season covers one full calendar month.
     */
    public function isMonth(): bool
    {
        return $this->start_date->isStartOfMonth()
            && $this->end_date->isEndOfMonth()
            && $this->start_date->isSameMonth($this->end_date);
    }

    /**
     * Active month seasons, optionally for one month number.
     *
     * @return Collection<int, static>
     */
    public static function months(?int $month = null): Collection
    {
        return static::query()
            ->active()
            ->whereDay('start_date', 1)
            ->when(
                $month !== null,
                fn (Builder $query): Builder => $query->whereMonth('start_date', $month),
            )
            ->orderBy('start_date')
            ->orderBy('id')
            ->get()
            ->filter(fn (self $season): bool => $season->isMonth())
            ->values();
    }

    /**
     * Find the active season for a calendar month.
     */
    public static function month(int $month): ?self
    {
        return static::months($month)->first();
    }

    /**
     * Whether this experience already has prices on the season.
     */
    public function hasPrices(int $experienceId): bool
    {
        return $this->prices()
            ->whereIn(
                'experience_category_id',
                BoatExperienceCategory::query()->where('experience_id', $experienceId)->select('id'),
            )
            ->exists();
    }

    /** @return HasMany<BoatCategoryPrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(BoatCategoryPrice::class, 'season_id');
    }
}
