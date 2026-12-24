<?php

use App\Modules\Experience\Database\Seeders\BoatExperienceSeasonSeeder;
use App\Modules\Experience\Models\BoatExperienceSeason;

test('months returns only active full calendar months', function () {
    $this->seed(BoatExperienceSeasonSeeder::class);

    $june = BoatExperienceSeason::month(6);
    assert($june instanceof BoatExperienceSeason);
    $june->update(['is_active' => false]);

    BoatExperienceSeason::factory()->create([
        'start_date' => now()->subYear()->startOfYear()->toDateString(),
        'end_date' => now()->subYear()->endOfYear()->toDateString(),
    ]);

    $months = BoatExperienceSeason::months();

    expect($months)->toHaveCount(11)
        ->and($months->pluck('id')->all())->not->toContain($june->id);
});

test('month returns the active season for that calendar month', function () {
    $this->seed(BoatExperienceSeasonSeeder::class);

    $july = BoatExperienceSeason::month(7);

    expect($july)->not->toBeNull()
        ->and($july?->start_date->month)->toBe(7)
        ->and($july?->is_active)->toBeTrue();
});

test('month returns null when that month is inactive', function () {
    $this->seed(BoatExperienceSeasonSeeder::class);

    $june = BoatExperienceSeason::month(6);
    assert($june instanceof BoatExperienceSeason);
    $june->update(['is_active' => false]);

    expect(BoatExperienceSeason::month(6))->toBeNull();
});

test('a year-long season is not a calendar month', function () {
    $season = BoatExperienceSeason::factory()->make();

    expect($season->isMonth())->toBeFalse();
});
