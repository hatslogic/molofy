<?php

namespace App\Modules\Provider\Services;

use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceSeason;
use App\Modules\Provider\Repositories\ProviderBoatRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for editing a provider's boats, schedules, and prices.
 */
class ProviderBoatService
{
    /**
     * Create a new provider boat service instance.
     */
    public function __construct(
        private ProviderBoatRepository $boatsRepository,
    ) {}

    /**
     * Load the boat details payload for the admin show page.
     */
    public function show(Boat $boat): Boat
    {
        return $this->boatsRepository->loadForShow($boat);
    }

    /**
     * Update the boat's online limit and its experience schedules in one transaction.
     *
     * @param  array<string, mixed>  $data  Validated payload: online_seat_limit and experiences (id, default_departure_time, default_return_time).
     */
    public function update(Boat $boat, array $data): Boat
    {
        return DB::transaction(function () use ($boat, $data): Boat {
            $this->boatsRepository->updateBoat($boat, ['online_seat_limit' => $data['online_seat_limit']]);

            foreach ($data['experiences'] as $experience) {
                $this->boatsRepository->updateExperience($boat, $experience['id'], [
                    'default_departure_time' => $experience['default_departure_time'],
                    'default_return_time' => $experience['default_return_time'],
                ]);
            }

            return $boat;
        });
    }

    /**
     * Update one experience schedule and the boat online seat limit.
     *
     * @param  array{experience_id: int, online_seat_limit: int, default_departure_time: string|null, default_return_time: string|null}  $data
     */
    public function updateTimes(Boat $boat, array $data): Boat
    {
        return DB::transaction(function () use ($boat, $data): Boat {
            $this->boatsRepository->updateBoat($boat, ['online_seat_limit' => $data['online_seat_limit']]);
            $this->boatsRepository->updateExperience($boat, $data['experience_id'], [
                'default_departure_time' => $data['default_departure_time'],
                'default_return_time' => $data['default_return_time'],
            ]);

            return $boat;
        });
    }

    /**
     * Update category base prices for one experience.
     *
     * @param  array{experience_id: int, categories: list<array{id: int, base_price: numeric-string|int|float}>}  $data
     */
    public function updateBasePrices(Boat $boat, array $data): Boat
    {
        return DB::transaction(function () use ($boat, $data): Boat {
            $experience = $this->findExperience($boat, $data['experience_id']);

            foreach ($data['categories'] as $category) {
                $this->boatsRepository->updateCategoryBasePrice(
                    $experience,
                    (int) $category['id'],
                    number_format((float) $category['base_price'], 2, '.', ''),
                );
            }

            return $boat;
        });
    }

    /**
     * Store category prices on a shared month season.
     *
     * @param  array{experience_id: int, season_id: int, prices: list<array{category_id: int, price: numeric-string|int|float}>}  $data
     */
    public function storeSeasonalPrices(Boat $boat, array $data): Boat
    {
        return DB::transaction(function () use ($boat, $data): Boat {
            $experience = $this->findExperience($boat, $data['experience_id']);
            $season = $this->findSeason($data['season_id']);
            $this->ensureMonthFree($experience, $season);
            $this->savePrices($experience, $season, $data['prices']);

            return $boat;
        });
    }

    /**
     * Replace category prices on the existing month season.
     *
     * @param  array{experience_id: int, prices: list<array{category_id: int, price: numeric-string|int|float}>}  $data
     */
    public function updateSeasonalPrices(Boat $boat, int $month, array $data): Boat
    {
        return DB::transaction(function () use ($boat, $month, $data): Boat {
            $experience = $this->findExperience($boat, $data['experience_id']);
            $season = $this->requireMonth($month);
            $this->requirePrices($experience, $season);
            $this->boatsRepository->deletePrices($experience, $season);
            $this->savePrices($experience, $season, $data['prices']);

            return $boat;
        });
    }

    /**
     * Delete an experience's recurring month prices and keep the shared season.
     */
    public function deleteSeasonalPrices(Boat $boat, int $experienceId, int $month): Boat
    {
        return DB::transaction(function () use ($boat, $experienceId, $month): Boat {
            $experience = $this->findExperience($boat, $experienceId);
            $season = $this->requireMonth($month);
            $this->requirePrices($experience, $season);
            $this->boatsRepository->deletePrices($experience, $season);

            return $boat;
        });
    }

    /**
     * Load an experience that belongs to the boat.
     */
    private function findExperience(Boat $boat, int $experienceId): BoatExperience
    {
        return $boat->experiences()->whereKey($experienceId)->firstOrFail();
    }

    /**
     * Load the selected active month season.
     */
    private function findSeason(int $seasonId): BoatExperienceSeason
    {
        $season = BoatExperienceSeason::query()->active()->find($seasonId);

        if (! $season || ! $season->isMonth()) {
            throw ValidationException::withMessages([
                'season_id' => __('The selected season is invalid.'),
            ]);
        }

        return $season;
    }

    /**
     * Reject a month that already has prices for this experience.
     */
    private function ensureMonthFree(BoatExperience $experience, BoatExperienceSeason $season): void
    {
        if ($season->hasPrices($experience->id)) {
            throw ValidationException::withMessages([
                'season_id' => __('Seasonal prices already exist for this month.'),
            ]);
        }
    }

    /**
     * Fail with 404 when this experience has no prices for the season.
     */
    private function requirePrices(BoatExperience $experience, BoatExperienceSeason $season): void
    {
        abort_unless($season->hasPrices($experience->id), 404);
    }

    /**
     * Load the active month season, or fail with 404.
     */
    private function requireMonth(int $month): BoatExperienceSeason
    {
        $season = BoatExperienceSeason::month($month);

        abort_if($season === null, 404);

        return $season;
    }

    /**
     * Save one price per submitted category.
     *
     * @param  list<array{category_id: int, price: numeric-string|int|float}>  $prices
     */
    private function savePrices(BoatExperience $experience, BoatExperienceSeason $season, array $prices): void
    {
        foreach ($prices as $row) {
            $experience->categories()->whereKey($row['category_id'])->firstOrFail();

            $this->boatsRepository->createPrice([
                'experience_category_id' => (int) $row['category_id'],
                'season_id' => $season->id,
                'start_date' => $season->start_date->toDateString(),
                'end_date' => $season->end_date->toDateString(),
                'price' => number_format((float) $row['price'], 2, '.', ''),
                'currency' => 'EUR',
            ]);
        }
    }
}
