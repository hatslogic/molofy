<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Services\BookingHistory;
use App\Modules\Core\Database\Seeders\EmailTemplateSeeder;
use App\Modules\Core\Models\Activity;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Provider\Models\BoatProviderScanAccess;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Services\OperatorAuthService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    app()->setLocale('en');
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
});

/**
 * Count boat booking history rows for an event.
 */
function historyCount(BoatBooking $booking, string $event): int
{
    return Activity::query()
        ->where('log_name', BookingHistory::LOG)
        ->where('subject_type', BoatBooking::class)
        ->where('subject_id', $booking->id)
        ->where('event', $event)
        ->count();
}

/**
 * Load one boat booking history row for an event.
 */
function historyRow(BoatBooking $booking, string $event): Activity
{
    return Activity::query()
        ->where('log_name', BookingHistory::LOG)
        ->where('subject_type', BoatBooking::class)
        ->where('subject_id', $booking->id)
        ->where('event', $event)
        ->latest('id')
        ->firstOrFail();
}

/**
 * Assert a history row stores translated sentences.
 */
function expectHistoryDescriptions(BoatBooking $booking, string $event): void
{
    $descriptions = historyRow($booking, $event)->descriptions;

    expect($descriptions)->toBeArray()
        ->toHaveKeys(['en', 'de', 'it'])
        ->and($descriptions['en'])->not->toBeEmpty()
        ->and($descriptions['de'])->not->toBeEmpty()
        ->and($descriptions['it'])->not->toBeEmpty();
}

/**
 * Create a public experience, open departure and visitor payload for a website booking.
 *
 * @return array{0: BoatExperience, 1: array<string, mixed>}
 */
function historyWebsiteBooking(): array
{
    $experience = BoatExperience::factory()->create([
        'slug' => 'history-island-hop',
        'is_active' => true,
    ]);
    $experience->boat->update(['is_active' => true, 'timezone' => 'Europe/Rome']);
    BoatExperienceCategory::factory()->create([
        'experience_id' => $experience->id,
        'code' => 'adult',
        'base_price' => '150.00',
        'consumes_seat' => true,
        'is_active' => true,
    ]);
    $start = Carbon::parse('2027-06-18 10:00:00', 'Europe/Rome')->utc();
    BoatDeparture::factory()->create([
        'experience_id' => $experience->id,
        'boat_id' => $experience->boat_id,
        'departure_at' => $start,
        'return_at' => $start->copy()->addHours(6),
        'status' => 'open',
        'seat_limit' => 10,
    ]);

    return [$experience, [
        'boat' => $experience->slug,
        'date' => '2027-06-18',
        'adults' => 2,
        'children' => 0,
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
    ]];
}

/**
 * Create an operator scan login and a confirmed booking for today.
 *
 * @return array{0: string, 1: BoatBooking, 2: Provider, 3: User}
 */
function historyOperatorBooking(): array
{
    $provider = Provider::factory()->create();
    $key = 'history-scan';
    BoatProviderScanAccess::query()->create([
        'provider_id' => $provider->id,
        'scan_link' => "http://molofy.test/scan/providers/{$key}",
        'pin_encrypted' => '123456',
        'is_active' => true,
        'credential_version' => 1,
    ]);
    $user = User::query()->updateOrCreate(
        ['email' => $provider->email],
        [
            'first_name' => 'Lucia',
            'last_name' => 'Marino',
            'password' => Hash::make('password'),
            'is_platform_admin' => false,
            'is_active' => true,
            'preferred_language' => 'it',
        ],
    );
    $user->forceFill(['email_verified_at' => now()])->save();
    $user->syncRoles([OperatorAuthService::ROLE_BOAT_OPERATOR]);
    $provider->users()->syncWithoutDetaching([
        $user->id => ['role' => 'owner', 'is_active' => true],
    ]);

    $boat = Boat::factory()->for($provider)->create(['timezone' => 'UTC']);
    $experience = BoatExperience::factory()->for($boat)->create();
    $departure = BoatDeparture::factory()->for($experience, 'experience')->for($boat)->create([
        'departure_at' => now('UTC')->addHours(2)->seconds(0),
        'return_at' => now('UTC')->addHours(5)->seconds(0),
        'status' => 'open',
    ]);
    $booking = BoatBooking::factory()->for($departure, 'departure')->create([
        'booking_status' => 'confirmed',
        'booking_reference' => 'MLF-2026-HIST1',
    ]);
    BoatBookingItem::factory()->for($booking, 'booking')->create([
        'experience_category_id' => BoatExperienceCategory::factory()->create([
            'experience_id' => $experience->id,
        ])->id,
        'quantity' => 2,
        'unit_price' => '50.00',
        'line_total' => '100.00',
        'deposit_allocated' => '20.00',
    ]);

    return [$key, $booking->refresh(), $provider, $user];
}

test('creating a website booking writes one created history row', function () {
    [, $payload] = historyWebsiteBooking();

    $this->post(route('booking.visitor-information.store'), $payload)->assertRedirect();

    $booking = BoatBooking::query()->sole();

    expect(historyCount($booking, 'booking_created'))->toBe(1);
    expectHistoryDescriptions($booking, 'booking_created');
    expect(historyRow($booking, 'booking_created')->properties->get('guest_name'))->toBe('Alex Example');
});

test('a succeeded payment writes one payment history row', function () {
    $booking = makeBooking(paid: false);

    BoatPayment::factory()->for($booking, 'booking')->create([
        'status' => 'succeeded',
        'amount' => '20.00',
        'paid_at' => now(),
    ]);

    expect(historyCount($booking, 'payment'))->toBe(1);
    expectHistoryDescriptions($booking, 'payment');
});

test('sending a confirmation email writes one email history row', function () {
    $this->seed(EmailTemplateSeeder::class);
    $booking = makeBooking();

    $this->actingAs(makeBookingAdmin())
        ->post(route('bookings.resend-confirmation', $booking), ['type' => 'first'])
        ->assertRedirect(route('bookings.show', $booking));

    expect(historyCount($booking, 'email'))->toBe(1);
    expectHistoryDescriptions($booking, 'email');
});

test('checking a booking in writes one check-in history row', function () {
    [$key, $booking, $provider, $user] = historyOperatorBooking();
    $this->actingAs($user)->withSession([
        OperatorAuthService::SESSION_PROVIDER_ID => $provider->id,
        OperatorAuthService::SESSION_SCAN_KEY => $key,
        OperatorAuthService::SESSION_CREDENTIAL_VERSION => 1,
    ]);

    $this->postJson(route('operator.check-in', ['scanKey' => $key]), [
        'booking_reference' => (string) $booking->secure_token_encrypted,
    ])->assertOk();

    expect(historyCount($booking, 'check_in'))->toBe(1);
    expectHistoryDescriptions($booking, 'check_in');
});

test('moving a booking writes one move history row', function () {
    $booking = makeBooking();
    $target = BoatDeparture::factory()->create([
        'experience_id' => $booking->departure->experience_id,
        'departure_at' => now()->addMonths(2)->setTime(9, 0),
        'return_at' => now()->addMonths(2)->setTime(12, 0),
        'seat_limit' => 5,
    ]);

    $this->actingAs(makeBookingAdmin())
        ->post(route('bookings.move', $booking), [
            'departure_id' => $target->id,
            'reason' => 'Weather forecast',
        ])
        ->assertRedirect(route('bookings.show', $booking));

    expect(historyCount($booking, 'move'))->toBe(1);
    expectHistoryDescriptions($booking, 'move');
});

test('cancelling a booking writes cancellation and refund history rows', function () {
    $this->seed(EmailTemplateSeeder::class);
    $booking = makeBooking(['free_cancel_until' => now()->addDays(5)]);

    $this->actingAs(makeBookingAdmin())
        ->post(route('bookings.cancel', $booking), [
            'cancellation_source' => 'guest',
            'reason' => 'Guest is ill',
        ])
        ->assertRedirect(route('bookings.show', $booking));

    expect(historyCount($booking, 'cancellation'))->toBe(1)
        ->and(historyCount($booking, 'refund'))->toBe(1);
    expectHistoryDescriptions($booking, 'cancellation');
    expectHistoryDescriptions($booking, 'refund');
});

test('adding a note writes one note history row', function () {
    $booking = makeBooking();

    $this->actingAs(makeBookingAdmin())
        ->post(route('bookings.notes.store', $booking), ['note' => 'Window seat please'])
        ->assertRedirect(route('bookings.show', $booking));

    expect(historyCount($booking, 'note'))->toBe(1);
    expectHistoryDescriptions($booking, 'note');
});
