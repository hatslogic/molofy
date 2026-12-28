<?php

namespace App\Modules\Provider\Http\Resources;

use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceSeason;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * Boat details payload for the admin manage-boat page.
 *
 * @mixin Boat
 */
class ProviderBoatShowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $experiences = $this->experiences
            ->sortBy([
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        $selectedId = $request->integer('experience');
        $selected = $experiences->firstWhere('id', $selectedId) ?? $experiences->first();
        $seasons = BoatExperienceSeason::months();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'boat_type' => $this->boatType?->name,
            'max_capacity' => $this->max_capacity,
            'online_seat_limit' => $this->online_seat_limit,
            'is_active' => (bool) $this->is_active,
            'provider' => [
                'id' => $this->provider->id,
                'company_name' => $this->provider->company_name,
            ],
            'selected_experience_id' => $selected?->id,
            'seasons' => $seasons
                ->map(fn (BoatExperienceSeason $season): array => [
                    'id' => $season->id,
                    'month' => $season->start_date->month,
                    'name' => $season->name,
                ])
                ->all(),
            'experiences' => $experiences
                ->map(fn (BoatExperience $experience): array => $this->experiencePayload($experience, $seasons))
                ->all(),
        ];
    }

    /**
     * Map one experience with categories and recurring month prices.
     *
     * @param  Collection<int, BoatExperienceSeason>  $seasons
     * @return array<string, mixed>
     */
    private function experiencePayload(BoatExperience $experience, Collection $seasons): array
    {
        $categories = $experience->categories
            ->where('is_active', true)
            ->sortBy([
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        return [
            'id' => $experience->id,
            'title' => $experience->title,
            'default_departure_time' => $this->formatTime($experience->default_departure_time),
            'default_return_time' => $this->formatTime($experience->default_return_time),
            'is_active' => (bool) $experience->is_active,
            'categories' => $categories
                ->map(fn (BoatExperienceCategory $category): array => [
                    'id' => $category->id,
                    'code' => $category->code,
                    'name' => $category->name,
                    'min_age' => $category->min_age,
                    'max_age' => $category->max_age,
                    'base_price' => (string) $category->base_price,
                ])
                ->all(),
            'seasonal_prices' => $this->seasonalPrices($categories, $seasons),
        ];
    }

    /**
     * List months that already have category prices for this experience.
     *
     * @param  Collection<int, BoatExperienceCategory>  $categories
     * @param  Collection<int, BoatExperienceSeason>  $seasons
     * @return list<array{month: int, season_id: int, prices: list<array{category_id: int, price: string}>}>
     */
    private function seasonalPrices(Collection $categories, Collection $seasons): array
    {
        $pricesBySeason = [];

        foreach ($categories as $category) {
            foreach ($category->prices as $price) {
                $pricesBySeason[$price->season_id][] = $price;
            }
        }

        $rows = [];

        foreach ($seasons as $season) {
            $prices = [];

            foreach ($pricesBySeason[$season->id] ?? [] as $price) {
                $prices[] = [
                    'category_id' => $price->experience_category_id,
                    'price' => (string) $price->price,
                ];
            }

            if ($prices === []) {
                continue;
            }

            $rows[] = [
                'month' => $season->start_date->month,
                'season_id' => $season->id,
                'prices' => $prices,
            ];
        }

        return $rows;
    }

    /**
     * Format a time as HH:MM.
     */
    private function formatTime(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }
}
