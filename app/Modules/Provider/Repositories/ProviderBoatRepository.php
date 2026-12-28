<?php

namespace App\Modules\Provider\Repositories;

use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Models\BoatCategoryPrice;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceSeason;
use App\Modules\Experience\Services\ExperiencePriceService;

/**
 * Data access for updating a provider's boats and their experiences.
 */
class ProviderBoatRepository
{
    /**
     * Load a boat with the relations needed by the admin details page.
     */
    public function loadForShow(Boat $boat): Boat
    {
        return $boat->load([
            'provider',
            'boatType',
            'experiences' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            'experiences.categories' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            'experiences.categories.prices.season',
        ]);
    }

    /**
     * Update the boat's online seat limit.
     *
     * @param  array{online_seat_limit: int}  $attributes
     */
    public function updateBoat(Boat $boat, array $attributes): Boat
    {
        $boat->update($attributes);

        return $boat;
    }

    /**
     * Update an experience that belongs to the given boat.
     *
     * @param  array{default_departure_time: string|null, default_return_time: string|null}  $attributes
     */
    public function updateExperience(Boat $boat, int $experienceId, array $attributes): BoatExperience
    {
        $experience = $boat->experiences()->whereKey($experienceId)->firstOrFail();
        $experience->update($attributes);

        return $experience;
    }

    /**
     * Update a category base price that belongs to the given experience.
     */
    public function updateCategoryBasePrice(BoatExperience $experience, int $categoryId, string $basePrice): BoatExperienceCategory
    {
        $category = $experience->categories()->whereKey($categoryId)->firstOrFail();
        $category->update(['base_price' => $basePrice]);

        return $category;
    }

    /**
     * Save one category price for a season.
     *
     * @param  array{experience_category_id: int, season_id: int, start_date: string, end_date: string, price: string, currency: string}  $attributes
     */
    public function createPrice(array $attributes): BoatCategoryPrice
    {
        return BoatCategoryPrice::query()->create([
            ...$attributes,
            'period_type' => ExperiencePriceService::PERIOD_SEASON,
        ]);
    }

    /**
     * Delete this experience's prices for a season.
     */
    public function deletePrices(BoatExperience $experience, BoatExperienceSeason $season): void
    {
        $season->prices()
            ->whereIn('experience_category_id', $experience->categories()->select('id'))
            ->delete();
    }
}
