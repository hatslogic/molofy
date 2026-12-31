<?php

use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Browser', 'Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Create an active public experience with adult/child pricing for booking tests.
 */
function bookingWebsiteExperience(array $overrides = []): BoatExperience
{
    $experience = BoatExperience::factory()->create(array_merge([
        'slug' => 'booking-island-hop',
        'is_active' => true,
        'title' => [
            'de' => 'Insel-Ausflug',
            'en' => 'Island hop',
            'it' => 'Giro delle isole',
        ],
        'short_description' => [
            'de' => 'Tagesausflug.',
            'en' => 'A day trip.',
            'it' => 'Gita di un giorno.',
        ],
        'description' => [
            'de' => 'Beschreibung.',
            'en' => 'Description.',
            'it' => 'Descrizione.',
        ],
    ], $overrides));

    $experience->boat->update([
        'is_active' => true,
        'timezone' => 'Europe/Rome',
    ]);

    BoatExperienceCategory::factory()->create([
        'experience_id' => $experience->id,
        'code' => 'adult',
        'name' => [
            'de' => 'Erwachsene',
            'en' => 'Adults',
            'it' => 'Adulti',
        ],
        'base_price' => '150.00',
        'consumes_seat' => true,
        'is_active' => true,
        'sort_order' => 0,
    ]);

    BoatExperienceCategory::factory()->create([
        'experience_id' => $experience->id,
        'code' => 'child',
        'name' => [
            'de' => 'Kinder',
            'en' => 'Children',
            'it' => 'Bambini',
        ],
        'base_price' => '90.00',
        'consumes_seat' => true,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    return $experience->fresh(['boat', 'categories']);
}

/**
 * Open a departure on the given local calendar day for an experience.
 */
function bookingOpenDeparture(BoatExperience $experience, string $localDate = '2027-06-18', int $seatLimit = 10): BoatDeparture
{
    $start = Carbon::parse("{$localDate} 10:00:00", 'Europe/Rome')->utc();

    return BoatDeparture::factory()->create([
        'experience_id' => $experience->id,
        'boat_id' => $experience->boat_id,
        'departure_at' => $start,
        'return_at' => $start->copy()->addHours(6),
        'status' => 'open',
        'seat_limit' => $seatLimit,
        'physical_capacity' => max($seatLimit, 12),
    ]);
}

/**
 * Valid visitor payload for website booking posts.
 *
 * @return array<string, mixed>
 */
function bookingVisitorPayload(array $overrides = []): array
{
    return array_merge([
        'firstName' => 'Alex',
        'lastName' => 'Example',
        'email' => 'alex@example.com',
        'phone' => '+49 170 1234567',
        'street' => 'Example Street 12',
        'postalCity' => '80331 Munich',
        'country' => 'Germany',
        'referral' => 'Google search',
        'requests' => 'Window seat please',
        'newsletter' => true,
    ], $overrides);
}

/**
 * Draft query fields for an experience booking.
 *
 * @return array<string, mixed>
 */
function bookingDraftPayload(BoatExperience $experience, array $overrides = []): array
{
    return array_merge([
        'boat' => $experience->slug,
        'date' => '2027-06-18',
        'adults' => 2,
        'children' => 1,
    ], $overrides);
}

/**
 * Confirm payload with the required legal acceptances.
 *
 * @return array<string, mixed>
 */
function bookingConfirmPayload(BoatExperience $experience, array $overrides = []): array
{
    return bookingDraftPayload($experience, array_merge([
        'accept_terms' => true,
        'accept_withdrawal' => true,
    ], $overrides));
}
