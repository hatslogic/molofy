<?php

use App\Modules\Experience\Database\Seeders\BoatExperienceSeasonSeeder;
use App\Modules\Experience\Models\BoatCategoryPrice;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceSeason;
use App\Modules\Experience\Services\ExperiencePriceService;
use Illuminate\Support\Carbon;

/**
 * Create an adult category with a known base price.
 */
function pricedCategory(string $basePrice = '150.00'): BoatExperienceCategory
{
    $experience = BoatExperience::factory()->create();

    return BoatExperienceCategory::factory()->create([
        'experience_id' => $experience->id,
        'code' => 'adult',
        'base_price' => $basePrice,
    ]);
}

/**
 * Persist a category price row for the given period.
 */
function persistCategoryPrice(
    BoatExperienceCategory $category,
    string $periodType,
    string $startDate,
    string $endDate,
    string $price,
    ?int $seasonId = null,
): BoatCategoryPrice {
    return BoatCategoryPrice::query()->create([
        'experience_category_id' => $category->id,
        'season_id' => $seasonId,
        'period_type' => $periodType,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'price' => $price,
        'currency' => 'EUR',
    ]);
}

/**
 * Persist a recurring full-month season and its category price.
 */
function persistMonthSeasonPrice(BoatExperienceCategory $category, int $month, string $price): BoatExperienceSeason
{
    test()->seed(BoatExperienceSeasonSeeder::class);
    $season = BoatExperienceSeason::month($month);
    assert($season instanceof BoatExperienceSeason);
    persistCategoryPrice(
        $category,
        'season',
        $season->start_date->toDateString(),
        $season->end_date->toDateString(),
        $price,
        $season->id,
    );

    return $season;
}

test('base price is used when no month price exists', function () {
    $category = pricedCategory();

    $price = app(ExperiencePriceService::class)->unitPrice(
        $category,
        Carbon::parse('2027-06-18'),
    );

    expect($price)->toBe(150.0);
});

test('month season price is used for that calendar month', function () {
    $category = pricedCategory();
    persistMonthSeasonPrice($category, 6, '170.00');

    $prices = app(ExperiencePriceService::class);

    expect($prices->unitPrice($category->fresh(), Carbon::parse('2027-06-18')))->toBe(170.0)
        ->and($prices->unitPrice($category->fresh(), Carbon::parse('2027-07-01')))->toBe(150.0);
});

test('month season price applies in later years', function () {
    $category = pricedCategory();
    persistMonthSeasonPrice($category, 6, '199.00');

    $prices = app(ExperiencePriceService::class);

    expect($prices->unitPrice($category->fresh(), Carbon::parse('2027-06-18')))->toBe(199.0)
        ->and($prices->unitPrice($category->fresh(), Carbon::parse('2028-06-02')))->toBe(199.0)
        ->and($prices->unitPrice($category->fresh(), Carbon::parse('2027-07-02')))->toBe(150.0);
});

test('lowest price uses the cheapest resolved month in the next year', function () {
    $category = pricedCategory('150.00');
    persistMonthSeasonPrice($category, 6, '120.00');

    $lowest = app(ExperiencePriceService::class)->lowestPrice(
        $category->fresh(),
        Carbon::parse('2026-12-22'),
    );

    expect($lowest)->toBe(120.0);
});
