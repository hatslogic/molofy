<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Boat\Database\Seeders\BoatTypeSeeder;
use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Database\Seeders\BoatExperienceSeasonSeeder;
use App\Modules\Experience\Database\Seeders\BoatExperienceTypeSeeder;
use App\Modules\Experience\Models\BoatCategoryPrice;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceSeason;
use App\Modules\Experience\Services\ExperiencePriceService;
use App\Modules\Provider\Database\Seeders\ProviderTypeSeeder;
use App\Modules\Provider\Models\Provider;
use Database\Seeders\DemoProviderBoatSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('season seeder stores twelve current-year month seasons', function () {
    $this->seed(BoatExperienceSeasonSeeder::class);

    $seasons = BoatExperienceSeason::query()->orderBy('start_date')->get();
    $englishNames = [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    ];

    expect($seasons)->toHaveCount(12);

    foreach ($seasons as $index => $season) {
        $month = $index + 1;
        $start = Carbon::create(now()->year, $month, 1);

        expect($season->getTranslation('name', 'en'))->toBe($englishNames[$month])
            ->and($season->getTranslation('name', 'de'))->not->toBeEmpty()
            ->and($season->getTranslation('name', 'it'))->not->toBeEmpty()
            ->and($season->start_date->toDateString())->toBe($start->toDateString())
            ->and($season->end_date->toDateString())->toBe($start->copy()->endOfMonth()->toDateString())
            ->and($season->is_active)->toBeTrue()
            ->and($season->isMonth())->toBeTrue();
    }

    $this->seed(BoatExperienceSeasonSeeder::class);

    expect(BoatExperienceSeason::query()->count())->toBe(12);
});

test('season seeder hides last year and keeps prices on the new months', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(BoatExperienceSeasonSeeder::class);

    $provider = Provider::factory()->create();
    $boat = Boat::factory()->for($provider)->create();
    $experience = BoatExperience::factory()->for($boat)->create();
    $adult = BoatExperienceCategory::factory()->create([
        'experience_id' => $experience->id,
        'code' => 'adult',
        'base_price' => '150.00',
    ]);
    $june = BoatExperienceSeason::query()->orderBy('id')->get()
        ->first(fn (BoatExperienceSeason $season): bool => $season->start_date->month === 6);

    BoatCategoryPrice::query()->create([
        'experience_category_id' => $adult->id,
        'season_id' => $june?->id,
        'period_type' => ExperiencePriceService::PERIOD_SEASON,
        'start_date' => $june?->start_date,
        'end_date' => $june?->end_date,
        'price' => '199.00',
        'currency' => 'EUR',
    ]);

    $this->travelTo(Carbon::parse((now()->year + 1).'-01-01'));
    $this->seed(BoatExperienceSeasonSeeder::class);

    $currentJune = BoatExperienceSeason::query()->active()->orderBy('id')->get()
        ->first(fn (BoatExperienceSeason $season): bool => $season->start_date->month === 6);
    $price = BoatCategoryPrice::query()->where('experience_category_id', $adult->id)->sole();
    $viewer = User::factory()->create(['email_verified_at' => now()]);
    $viewer->givePermissionTo('Providers View');

    expect(BoatExperienceSeason::query()->whereYear('start_date', now()->year - 1)->where('is_active', true)->count())->toBe(0)
        ->and(BoatExperienceSeason::query()->active()->count())->toBe(12)
        ->and(BoatExperienceSeason::query()->count())->toBe(24)
        ->and($price->season_id)->toBe($currentJune?->id)
        ->and(app(ExperiencePriceService::class)->unitPrice($adult->fresh(), Carbon::parse(now()->year.'-06-18')))->toBe(199.0);

    $this->actingAs($viewer)
        ->get(route('providers.boats.show', [$provider, $boat]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('boat.seasons', 12));
});

test('season seeder hides a year-long season and stores months', function () {
    $yearSeason = BoatExperienceSeason::factory()->create();

    $this->seed(BoatExperienceSeasonSeeder::class);

    expect($yearSeason->fresh()?->is_active)->toBeFalse()
        ->and(BoatExperienceSeason::months())->toHaveCount(12);
});

test('season seeder reuses the active month when a hidden duplicate exists', function () {
    $this->seed(BoatExperienceSeasonSeeder::class);

    $june = BoatExperienceSeason::month(6);
    assert($june instanceof BoatExperienceSeason);

    $hiddenJune = BoatExperienceSeason::factory()->create([
        'name' => $june->getTranslations('name'),
        'start_date' => $june->start_date->toDateString(),
        'end_date' => $june->end_date->toDateString(),
        'is_active' => false,
    ]);

    $this->seed(BoatExperienceSeasonSeeder::class);

    expect($june->fresh()?->is_active)->toBeTrue()
        ->and($hiddenJune->fresh()?->is_active)->toBeFalse()
        ->and(BoatExperienceSeason::months())->toHaveCount(12);
});

test('demo provider seeder does not create year-long seasons', function () {
    User::factory()->create(['is_platform_admin' => true]);

    $this->seed([
        ProviderTypeSeeder::class,
        BoatTypeSeeder::class,
        BoatExperienceTypeSeeder::class,
        BoatExperienceSeasonSeeder::class,
        RoleSeeder::class,
        DemoProviderBoatSeeder::class,
    ]);

    expect(BoatExperienceSeason::query()->count())->toBe(12)
        ->and(BoatExperienceSeason::query()->whereDate('start_date', now()->startOfYear()->toDateString())->whereDate('end_date', now()->endOfYear()->toDateString())->exists())->toBeFalse();
});
