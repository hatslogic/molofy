<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Database\Seeders\BoatExperienceSeasonSeeder;
use App\Modules\Experience\Models\BoatCategoryPrice;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceSeason;
use App\Modules\Experience\Services\ExperiencePriceService;
use App\Modules\Provider\Models\Provider;
use Database\Seeders\PermissionSeeder;
use Inertia\Support\SessionKey;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
});

/**
 * Create a verified platform admin with the platform_admin role.
 */
function boatDetailsAdmin(): User
{
    $user = User::factory()->create([
        'is_platform_admin' => true,
        'email_verified_at' => now(),
    ]);

    $user->syncRoles(['platform_admin']);

    return $user;
}

/**
 * Create a verified user that can view providers but cannot edit boats.
 */
function boatDetailsViewer(): User
{
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $user->givePermissionTo('Providers View');

    return $user;
}

/**
 * Create a provider boat with one experience and adult/child categories.
 *
 * @return array{0: Provider, 1: Boat, 2: BoatExperience, 3: BoatExperienceCategory, 4: BoatExperienceCategory}
 */
function boatDetailsFixture(): array
{
    $provider = Provider::factory()->create();
    $boat = Boat::factory()->for($provider)->create([
        'max_capacity' => 20,
        'online_seat_limit' => 10,
    ]);
    $experience = BoatExperience::factory()->for($boat)->create([
        'default_departure_time' => '09:00:00',
        'default_return_time' => '12:00:00',
    ]);
    $adult = BoatExperienceCategory::factory()->create([
        'experience_id' => $experience->id,
        'code' => 'adult',
        'name' => ['de' => 'Erwachsene', 'en' => 'Adults', 'it' => 'Adulti'],
        'min_age' => 9,
        'max_age' => 99,
        'base_price' => '150.00',
        'sort_order' => 0,
    ]);
    $child = BoatExperienceCategory::factory()->create([
        'experience_id' => $experience->id,
        'code' => 'child',
        'name' => ['de' => 'Kinder', 'en' => 'Children', 'it' => 'Bambini'],
        'min_age' => 2,
        'max_age' => 8,
        'base_price' => '90.00',
        'sort_order' => 1,
    ]);

    return [$provider, $boat, $experience, $adult, $child];
}

/**
 * Seed the shared month catalog and return one month season.
 */
function boatDetailsSeason(int $month = 6): BoatExperienceSeason
{
    test()->seed(BoatExperienceSeasonSeeder::class);

    $season = BoatExperienceSeason::month($month);

    assert($season instanceof BoatExperienceSeason);

    return $season;
}

/**
 * Persist category prices on a seeded month season.
 *
 * @param  array<int, string>  $prices
 */
function boatDetailsStoreMonth(BoatExperience $experience, array $prices, int $month = 6): BoatExperienceSeason
{
    $season = boatDetailsSeason($month);

    foreach ($prices as $categoryId => $price) {
        BoatCategoryPrice::query()->create([
            'experience_category_id' => $categoryId,
            'season_id' => $season->id,
            'period_type' => ExperiencePriceService::PERIOD_SEASON,
            'start_date' => $season->start_date,
            'end_date' => $season->end_date,
            'price' => $price,
            'currency' => 'EUR',
        ]);
    }

    return $season;
}

/**
 * Read the Inertia toast flashed by a write request.
 *
 * @return array{type: string, message: string}
 */
function boatDetailsToast(): array
{
    return session(SessionKey::FLASH_DATA)['toast'];
}

describe('show', function () {
    test('guests are redirected to login', function () {
        [$provider, $boat] = boatDetailsFixture();

        $this->get(route('providers.boats.show', [$provider, $boat]))
            ->assertRedirect(route('login'));
    });

    test('users without Providers View are forbidden', function () {
        [$provider, $boat] = boatDetailsFixture();
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('providers.boats.show', [$provider, $boat]))
            ->assertForbidden();
    });

    test('viewers can open the boat details page', function () {
        [$provider, $boat, $experience] = boatDetailsFixture();

        $this->actingAs(boatDetailsViewer())
            ->get(route('providers.boats.show', [$provider, $boat]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('providers/BoatShow')
                ->where('boat.id', $boat->id)
                ->where('boat.name', $boat->name)
                ->where('boat.provider.id', $provider->id)
                ->where('boat.selected_experience_id', $experience->id)
                ->where('boat.experiences.0.categories.0.base_price', '150.00')
                ->where('boat.experiences.0.categories.1.base_price', '90.00')
                ->where('boat.experiences.0.seasonal_prices', [])
                ->where('boat.seasons', []));
    });

    test('the boat details page lists shared month seasons', function () {
        [$provider, $boat] = boatDetailsFixture();
        app()->setLocale('en');
        $this->seed(BoatExperienceSeasonSeeder::class);
        $june = BoatExperienceSeason::query()->orderBy('start_date')->get()->first(
            fn (BoatExperienceSeason $season): bool => (int) $season->start_date->month === 6,
        );

        $this->actingAs(boatDetailsViewer())
            ->get(route('providers.boats.show', [$provider, $boat]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('boat.seasons', 12)
                ->where('boat.seasons.5.id', $june?->id)
                ->where('boat.seasons.5.month', 6)
                ->where('boat.seasons.5.name', 'June')
                ->missing('boat.seasons.5.start_date')
                ->missing('boat.seasons.5.end_date')
                ->where('boat.experiences.0.seasonal_prices', []));
    });

    test('a year-long season is hidden from seasonal prices', function () {
        [$provider, $boat, $experience, $adult] = boatDetailsFixture();
        $season = BoatExperienceSeason::factory()->create([
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);
        BoatCategoryPrice::query()->create([
            'experience_category_id' => $adult->id,
            'season_id' => $season->id,
            'period_type' => ExperiencePriceService::PERIOD_SEASON,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'price' => '150.00',
            'currency' => 'EUR',
        ]);

        $this->actingAs(boatDetailsViewer())
            ->get(route('providers.boats.show', [$provider, $boat]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('boat.experiences.0.seasonal_prices', []));
    });

    test('a boat that belongs to another provider returns 404', function () {
        [$provider, $boat] = boatDetailsFixture();
        $other = Provider::factory()->create();

        $this->actingAs(boatDetailsAdmin())
            ->get(route('providers.boats.show', [$other, $boat]))
            ->assertNotFound();

        $this->actingAs(boatDetailsAdmin())
            ->get(route('providers.boats.show', [$provider, $boat]))
            ->assertOk();
    });
});

describe('times', function () {
    test('editors can update times and the online seat limit', function () {
        [$provider, $boat, $experience] = boatDetailsFixture();

        $this->actingAs(boatDetailsAdmin())
            ->put(route('providers.boats.times.update', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'online_seat_limit' => 14,
                'default_departure_time' => '10:30',
                'default_return_time' => '15:00',
            ])
            ->assertRedirect(route('providers.boats.show', [
                'provider' => $provider,
                'boat' => $boat,
                'experience' => $experience->id,
            ]));

        expect($boat->refresh()->online_seat_limit)->toBe(14)
            ->and(substr((string) $experience->refresh()->default_departure_time, 0, 5))->toBe('10:30')
            ->and(substr((string) $experience->default_return_time, 0, 5))->toBe('15:00')
            ->and(boatDetailsToast())->toMatchArray([
                'type' => 'success',
                'message' => __('Boat times updated successfully.'),
            ]);
    });

    test('return time must be after departure time', function () {
        [$provider, $boat, $experience] = boatDetailsFixture();

        $this->actingAs(boatDetailsAdmin())
            ->from(route('providers.boats.show', [$provider, $boat]))
            ->put(route('providers.boats.times.update', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'online_seat_limit' => 10,
                'default_departure_time' => '15:00',
                'default_return_time' => '10:00',
            ])
            ->assertRedirect(route('providers.boats.show', [$provider, $boat]))
            ->assertSessionHasErrors([
                'default_return_time' => __('The return time must be after the departure time.'),
            ]);
    });

    test('users without Boats Edit cannot update times', function () {
        [$provider, $boat, $experience] = boatDetailsFixture();

        $this->actingAs(boatDetailsViewer())
            ->put(route('providers.boats.times.update', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'online_seat_limit' => 14,
                'default_departure_time' => '10:30',
                'default_return_time' => '15:00',
            ])
            ->assertForbidden();

        expect($boat->refresh()->online_seat_limit)->toBe(10);
    });
});

describe('base prices', function () {
    test('editors can update category base prices', function () {
        [$provider, $boat, $experience, $adult, $child] = boatDetailsFixture();

        $this->actingAs(boatDetailsAdmin())
            ->put(route('providers.boats.base-prices.update', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'categories' => [
                    ['id' => $adult->id, 'base_price' => 175],
                    ['id' => $child->id, 'base_price' => 95],
                ],
            ])
            ->assertRedirect(route('providers.boats.show', [
                'provider' => $provider,
                'boat' => $boat,
                'experience' => $experience->id,
            ]));

        expect((string) $adult->refresh()->base_price)->toBe('175.00')
            ->and((string) $child->refresh()->base_price)->toBe('95.00')
            ->and(boatDetailsToast()['message'])->toBe(__('Base prices updated successfully.'));
    });

    test('base prices must belong to the selected experience', function () {
        [$provider, $boat, $experience] = boatDetailsFixture();
        $foreign = BoatExperienceCategory::factory()->create();

        $this->actingAs(boatDetailsAdmin())
            ->from(route('providers.boats.show', [$provider, $boat]))
            ->put(route('providers.boats.base-prices.update', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'categories' => [
                    ['id' => $foreign->id, 'base_price' => 10],
                ],
            ])
            ->assertSessionHasErrors('categories.0.id');
    });

    test('users without Boats Edit cannot update base prices', function () {
        [$provider, $boat, $experience, $adult] = boatDetailsFixture();

        $this->actingAs(boatDetailsViewer())
            ->put(route('providers.boats.base-prices.update', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'categories' => [
                    ['id' => $adult->id, 'base_price' => 1],
                ],
            ])
            ->assertForbidden();

        expect((string) $adult->refresh()->base_price)->toBe('150.00');
    });
});

describe('seasonal prices', function () {
    test('editors can store recurring month prices', function () {
        [$provider, $boat, $experience, $adult, $child] = boatDetailsFixture();
        $season = boatDetailsSeason();

        $this->actingAs(boatDetailsAdmin())
            ->post(route('providers.boats.seasonal-prices.store', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'season_id' => $season->id,
                'prices' => [
                    ['category_id' => $adult->id, 'price' => 180],
                    ['category_id' => $child->id, 'price' => 110],
                ],
            ])
            ->assertRedirect(route('providers.boats.show', [
                'provider' => $provider,
                'boat' => $boat,
                'experience' => $experience->id,
            ]));

        $adultPrice = BoatCategoryPrice::query()
            ->where('experience_category_id', $adult->id)
            ->where('season_id', $season->id)
            ->sole();
        $childPrice = BoatCategoryPrice::query()
            ->where('experience_category_id', $child->id)
            ->where('season_id', $season->id)
            ->sole();

        expect($season->getTranslation('name', 'en'))->toBe('June')
            ->and($adultPrice->period_type)->toBe('season')
            ->and($adultPrice->start_date->toDateString())->toBe($season->start_date->toDateString())
            ->and($adultPrice->end_date->toDateString())->toBe($season->end_date->toDateString())
            ->and((string) $adultPrice->price)->toBe('180.00')
            ->and((string) $childPrice->price)->toBe('110.00')
            ->and(boatDetailsToast()['message'])->toBe(__('Seasonal prices saved successfully.'));
    });

    test('editors can store prices on a seeded shared season', function () {
        [$provider, $boat, $experience, $adult, $child] = boatDetailsFixture();
        $season = boatDetailsSeason(12);

        $this->actingAs(boatDetailsAdmin())
            ->post(route('providers.boats.seasonal-prices.store', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'season_id' => $season->id,
                'prices' => [
                    ['category_id' => $adult->id, 'price' => 180],
                    ['category_id' => $child->id, 'price' => 110],
                ],
            ])
            ->assertRedirect(route('providers.boats.show', [
                'provider' => $provider,
                'boat' => $boat,
                'experience' => $experience->id,
            ]));

        expect(BoatExperienceSeason::query()->count())->toBe(12)
            ->and(BoatCategoryPrice::query()->where('season_id', $season->id)->count())->toBe(2)
            ->and((string) BoatCategoryPrice::query()->where('experience_category_id', $adult->id)->sole()->price)->toBe('180.00');
    });

    test('a duplicate month is rejected', function () {
        [$provider, $boat, $experience, $adult, $child] = boatDetailsFixture();
        $season = boatDetailsStoreMonth($experience, [
            $adult->id => '180.00',
            $child->id => '110.00',
        ]);

        $this->actingAs(boatDetailsAdmin())
            ->from(route('providers.boats.show', [$provider, $boat]))
            ->post(route('providers.boats.seasonal-prices.store', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'season_id' => $season->id,
                'prices' => [
                    ['category_id' => $adult->id, 'price' => 200],
                    ['category_id' => $child->id, 'price' => 120],
                ],
            ])
            ->assertSessionHasErrors([
                'season_id' => __('Seasonal prices already exist for this month.'),
            ]);
    });

    test('a missing season is rejected', function () {
        [$provider, $boat, $experience, $adult, $child] = boatDetailsFixture();

        $this->actingAs(boatDetailsAdmin())
            ->from(route('providers.boats.show', [$provider, $boat]))
            ->post(route('providers.boats.seasonal-prices.store', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'prices' => [
                    ['category_id' => $adult->id, 'price' => 180],
                    ['category_id' => $child->id, 'price' => 110],
                ],
            ])
            ->assertSessionHasErrors([
                'season_id' => __('validation.required', ['attribute' => 'season id']),
            ]);

        expect(BoatCategoryPrice::query()->count())->toBe(0);
    });

    test('an inactive season is rejected', function () {
        [$provider, $boat, $experience, $adult, $child] = boatDetailsFixture();
        $season = boatDetailsSeason();
        $season->update(['is_active' => false]);

        $this->actingAs(boatDetailsAdmin())
            ->from(route('providers.boats.show', [$provider, $boat]))
            ->post(route('providers.boats.seasonal-prices.store', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'season_id' => $season->id,
                'prices' => [
                    ['category_id' => $adult->id, 'price' => 180],
                    ['category_id' => $child->id, 'price' => 110],
                ],
            ])
            ->assertSessionHasErrors([
                'season_id' => __('The selected season is invalid.'),
            ]);

        expect(BoatCategoryPrice::query()->count())->toBe(0);
    });

    test('editors can update and delete recurring month prices', function () {
        [$provider, $boat, $experience, $adult, $child] = boatDetailsFixture();
        $season = boatDetailsStoreMonth($experience, [
            $adult->id => '180.00',
            $child->id => '110.00',
        ]);

        $this->actingAs(boatDetailsAdmin())
            ->put(route('providers.boats.seasonal-prices.update', [$provider, $boat, 6]), [
                'experience_id' => $experience->id,
                'prices' => [
                    ['category_id' => $adult->id, 'price' => 190],
                    ['category_id' => $child->id, 'price' => 115],
                ],
            ])
            ->assertRedirect(route('providers.boats.show', [
                'provider' => $provider,
                'boat' => $boat,
                'experience' => $experience->id,
            ]));

        expect((string) BoatCategoryPrice::query()
            ->where('experience_category_id', $adult->id)
            ->where('season_id', $season->id)
            ->sole()
            ->price)->toBe('190.00');

        $this->actingAs(boatDetailsAdmin())
            ->delete(route('providers.boats.seasonal-prices.destroy', [$provider, $boat, 6]), [
                'experience_id' => $experience->id,
            ])
            ->assertRedirect(route('providers.boats.show', [
                'provider' => $provider,
                'boat' => $boat,
                'experience' => $experience->id,
            ]));

        $this->assertDatabaseHas('boat_experience_seasons', [
            'id' => $season->id,
        ]);
        $this->assertDatabaseMissing('boat_category_prices', [
            'experience_category_id' => $adult->id,
            'season_id' => $season->id,
        ]);
        expect(boatDetailsToast()['message'])->toBe(__('Seasonal prices deleted successfully.'));
    });

    test('an update keeps the existing season', function () {
        [$provider, $boat, $experience, $adult, $child] = boatDetailsFixture();
        $season = boatDetailsStoreMonth($experience, [
            $adult->id => '180.00',
            $child->id => '110.00',
        ]);
        $july = BoatExperienceSeason::month(7);
        assert($july instanceof BoatExperienceSeason);

        $this->actingAs(boatDetailsAdmin())
            ->put(route('providers.boats.seasonal-prices.update', [$provider, $boat, 6]), [
                'experience_id' => $experience->id,
                'season_id' => $july->id,
                'prices' => [
                    ['category_id' => $adult->id, 'price' => 195],
                    ['category_id' => $child->id, 'price' => 118],
                ],
            ])
            ->assertRedirect(route('providers.boats.show', [
                'provider' => $provider,
                'boat' => $boat,
                'experience' => $experience->id,
            ]));

        expect(BoatCategoryPrice::query()
            ->where('experience_category_id', $adult->id)
            ->where('season_id', $season->id)
            ->count())->toBe(1)
            ->and(BoatCategoryPrice::query()->where('season_id', $july->id)->count())->toBe(0)
            ->and((string) BoatCategoryPrice::query()
                ->where('experience_category_id', $adult->id)
                ->where('season_id', $season->id)
                ->sole()
                ->price)->toBe('195.00');
    });

    test('users without Boats Edit cannot store seasonal prices', function () {
        [$provider, $boat, $experience, $adult, $child] = boatDetailsFixture();

        $this->actingAs(boatDetailsViewer())
            ->post(route('providers.boats.seasonal-prices.store', [$provider, $boat]), [
                'experience_id' => $experience->id,
                'season_id' => 1,
                'prices' => [
                    ['category_id' => $adult->id, 'price' => 180],
                    ['category_id' => $child->id, 'price' => 110],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('boat_category_prices', [
            'experience_category_id' => $adult->id,
        ]);
    });
});
