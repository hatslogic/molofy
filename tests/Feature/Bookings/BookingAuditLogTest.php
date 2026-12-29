<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Core\Database\Seeders\EmailTemplateSeeder;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Services\DepartureClosureService;
use App\Modules\Provider\Models\BoatProviderScanAccess;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Services\OperatorAuthService;
use App\Modules\Provider\Services\OperatorCheckInService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    app()->setLocale('en');
    Notification::fake();
    $this->travelTo('2027-06-18 08:00:00');
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(EmailTemplateSeeder::class);

    $this->admin = User::factory()->create(['is_platform_admin' => true, 'email_verified_at' => now()]);
    $this->admin->syncRoles(['platform_admin']);
    $this->actingAs($this->admin);
});

/**
 * Create a confirmed booking with two guests and known contact details.
 */
function makeAuditBooking(): BoatBooking
{
    $provider = Provider::factory()->create();
    $boat = Boat::factory()->for($provider)->create(['timezone' => 'UTC']);
    $experience = BoatExperience::factory()->for($boat)->create();
    $departure = BoatDeparture::factory()->for($experience, 'experience')->for($boat)->create([
        'departure_at' => now()->addHours(2),
        'return_at' => now()->addHours(5),
        'status' => 'open',
    ]);
    $booking = BoatBooking::factory()->for($departure, 'departure')->create([
        'booking_status' => 'confirmed',
        'free_cancel_until' => now()->addDay(),
    ]);

    $booking->contactDetail()->update([
        'first_name' => 'Originalfirst',
        'last_name' => 'Originallast',
        'email' => 'original@example.test',
        'mobile_number' => '+4915111111111',
    ]);

    BoatBookingItem::factory()->for($booking, 'booking')->create([
        'experience_category_id' => BoatExperienceCategory::factory()->create(['experience_id' => $experience->id])->id,
        'quantity' => 2,
        'unit_price' => '50.00',
        'line_total' => '100.00',
        'deposit_allocated' => '20.00',
    ]);

    return $booking->refresh();
}

/**
 * Assert that an audit entry identifies the admin and the booking.
 *
 * @param  list<string>  $fields
 */
function expectBookingAudit(BoatBooking $booking, string $action, array $fields, User $admin): AuditLog
{
    $log = AuditLog::query()->where('action', $action)->latest('id')->firstOrFail();

    expect($log->only(['user_id', 'provider_id', 'actor_type', 'entity_type', 'entity_id', 'old_values', 'new_values', 'reason']))
        ->toBe([
            'user_id' => $admin->id,
            'provider_id' => $booking->provider_id,
            'actor_type' => 'admin',
            'entity_type' => 'boat_booking',
            'entity_id' => $booking->id,
            'old_values' => null,
            'new_values' => ['fields' => $fields],
            'reason' => null,
        ]);

    return $log;
}

test('contact changes record only the changed field names', function () {
    $booking = makeAuditBooking();
    $contact = [
        'first_name' => 'Originalfirst',
        'last_name' => 'Originallast',
        'email' => 'changed@example.test',
        'mobile_number' => '+4915111111111',
    ];

    $this->put(route('bookings.contact.update', $booking), $contact)->assertRedirect(route('bookings.show', $booking));
    $this->put(route('bookings.contact.update', $booking), $contact)->assertRedirect(route('bookings.show', $booking));
    $this->put(route('bookings.contact.update', $booking), [...$contact, 'email' => 'invalid'])->assertSessionHasErrors('email');

    expectBookingAudit($booking, 'booking.contact_updated', ['email'], $this->admin);
    expect(AuditLog::query()->count())->toBe(1)
        ->and(AuditLog::query()->get()->toJson())->not->toContain('original@example.test')
        ->and(AuditLog::query()->get()->toJson())->not->toContain('changed@example.test')
        ->and($booking->contactDetail()->first()->email)->toBe('changed@example.test');
});

test('moves record the departure field without copying the reason', function () {
    $booking = makeAuditBooking();
    $target = BoatDeparture::factory()->create([
        'experience_id' => $booking->departure->experience_id,
        'boat_id' => $booking->departure->boat_id,
        'departure_at' => now()->addDays(2),
        'return_at' => now()->addDays(2)->addHours(3),
        'status' => 'open',
    ]);

    $this->post(route('bookings.move', $booking), ['departure_id' => $booking->departure_id, 'reason' => 'Private move reason'])
        ->assertSessionHasErrors('departure_id');
    expect(AuditLog::query()->count())->toBe(0);

    $this->post(route('bookings.move', $booking), ['departure_id' => $target->id, 'reason' => 'Private move reason'])
        ->assertRedirect(route('bookings.show', $booking));

    expectBookingAudit($booking, 'booking.moved', ['departure_id'], $this->admin);
    expect(AuditLog::query()->count())->toBe(1)
        ->and($booking->fresh()->departure_id)->toBe($target->id);
});

test('partial and full cancellations are recorded once each', function () {
    $booking = makeAuditBooking();
    $item = $booking->items()->first();

    $this->post(route('bookings.cancel', $booking), [
        'cancellation_type' => 'partial',
        'cancellation_source' => 'guest',
        'reason' => 'Private cancellation reason',
        'items' => [['id' => $item->id, 'quantity' => 1]],
    ])->assertRedirect(route('bookings.show', $booking));

    expectBookingAudit($booking, 'booking.cancelled', ['booking_status'], $this->admin);

    $this->post(route('bookings.cancel', $booking), ['cancellation_source' => 'guest', 'reason' => 'Private cancellation reason'])
        ->assertRedirect(route('bookings.show', $booking));

    expectBookingAudit($booking, 'booking.cancelled', ['booking_status'], $this->admin);

    $this->post(route('bookings.cancel', $booking), ['cancellation_source' => 'guest', 'reason' => 'Again'])
        ->assertSessionHasErrors('reason');

    expect(AuditLog::query()->count())->toBe(2)
        ->and(AuditLog::query()->get()->toJson())->not->toContain('Private cancellation reason');
});

test('closing a departure records the cancellation of its bookings', function () {
    $booking = makeAuditBooking();

    $this->travel(-1)->days();

    app(DepartureClosureService::class)->close($booking->departure, true, 'Weather', $this->admin);

    expectBookingAudit($booking, 'booking.cancelled', ['booking_status'], $this->admin);
    expect(AuditLog::query()->count())->toBe(1);
});

test('operator check-ins and admin reversals are recorded with their actors', function () {
    $booking = makeAuditBooking();
    $provider = $booking->provider;
    $operator = User::factory()->create(['email_verified_at' => now()]);
    $operator->syncRoles([OperatorAuthService::ROLE_BOAT_OPERATOR]);
    $this->actingAs($operator);

    app(OperatorCheckInService::class)->allowIn($provider, (string) $booking->secure_token_encrypted);

    $log = AuditLog::query()->sole();
    expect($log->only(['user_id', 'provider_id', 'actor_type', 'entity_type', 'entity_id', 'action', 'new_values']))
        ->toBe([
            'user_id' => $operator->id,
            'provider_id' => $provider->id,
            'actor_type' => 'provider',
            'entity_type' => 'boat_booking',
            'entity_id' => $booking->id,
            'action' => 'booking.checked_in',
            'new_values' => ['fields' => ['checked_in_at', 'guest_count', 'seat_count']],
        ]);

    $this->actingAs($this->admin)
        ->post(route('bookings.check-in.cancel', $booking), ['reason' => 'Private undo reason', 'note' => 'Private undo note'])
        ->assertRedirect(route('bookings.show', $booking));

    expectBookingAudit($booking, 'booking.check_in_cancelled', ['undone_at', 'undone_by', 'undo_reason'], $this->admin);

    $this->post(route('bookings.check-in.cancel', $booking), ['reason' => 'Again'])->assertSessionHasErrors('reason');

    expect(AuditLog::query()->count())->toBe(2)
        ->and(AuditLog::query()->get()->toJson())->not->toContain('Private undo');
});

test('exports record one entry with the active filter names', function () {
    makeAuditBooking();

    $this->post(route('bookings.export'), ['search' => 'original@example.test', 'booking_status' => ['confirmed']])
        ->assertOk()
        ->assertDownload();

    $log = AuditLog::query()->sole();
    expect($log->only(['user_id', 'provider_id', 'actor_type', 'entity_type', 'entity_id', 'action', 'new_values']))
        ->toBe([
            'user_id' => $this->admin->id,
            'provider_id' => null,
            'actor_type' => 'admin',
            'entity_type' => 'bookings_export',
            'entity_id' => 0,
            'action' => 'bookings.exported',
            'new_values' => ['fields' => ['search', 'booking_status']],
        ]);

    $this->post(route('bookings.export'), ['departure_from' => 'invalid'])->assertSessionHasErrors();
    expect(AuditLog::query()->count())->toBe(1);

    $this->post(route('bookings.export'))->assertOk();
    expect(AuditLog::query()->latest('id')->first()->new_values)->toBe(['fields' => []]);
});

test('pin renewals record the provider and admin without credentials', function () {
    $provider = Provider::factory()->create();

    $this->post(route('providers.scan-access.regenerate', $provider))->assertRedirect(route('providers.index'));

    $access = BoatProviderScanAccess::query()->where('provider_id', $provider->id)->sole();
    $log = AuditLog::query()->sole();

    expect($log->only(['user_id', 'provider_id', 'actor_type', 'entity_type', 'entity_id', 'action', 'old_values', 'new_values']))
        ->toBe([
            'user_id' => $this->admin->id,
            'provider_id' => $provider->id,
            'actor_type' => 'admin',
            'entity_type' => 'provider',
            'entity_id' => $provider->id,
            'action' => 'provider.pin_renewed',
            'old_values' => null,
            'new_values' => ['fields' => ['scan_link', 'pin_encrypted']],
        ])
        ->and($log->toJson())->not->toContain((string) $access->scan_link);
});
