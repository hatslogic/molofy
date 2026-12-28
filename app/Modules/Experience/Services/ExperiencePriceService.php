<?php

namespace App\Modules\Experience\Services;

use App\Modules\Experience\Models\BoatCategoryPrice;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceSeason;
use Illuminate\Support\Carbon;

/**
 * Resolve ticket prices from the month season, then the base rate.
 */
class ExperiencePriceService
{
    public const PERIOD_SEASON = 'season';

    /**
     * Resolve the unit price for a category on a local calendar date.
     */
    public function unitPrice(BoatExperienceCategory $category, Carbon $localDate): float
    {
        $category->loadMissing('prices.season');
        $month = (int) $localDate->month;

        $price = $category->prices->first(function (BoatCategoryPrice $row) use ($month): bool {
            $season = $row->season;

            return $season instanceof BoatExperienceSeason
                && $season->is_active
                && $season->isMonth()
                && $season->start_date->month === $month;
        });

        if ($price instanceof BoatCategoryPrice) {
            return round((float) $price->price, 2);
        }

        return round((float) $category->base_price, 2);
    }

    /**
     * Lowest resolved price across the next twelve local months.
     */
    public function lowestPrice(BoatExperienceCategory $category, Carbon $from): float
    {
        $prices = [];
        $cursor = $from->copy()->startOfMonth();

        for ($monthOffset = 0; $monthOffset < 12; $monthOffset++) {
            $prices[] = $this->unitPrice($category, $cursor->copy()->addMonths($monthOffset));
        }

        return min($prices);
    }
}
