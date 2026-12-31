<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingCheckInItem;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Services\BookingTicketService;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Provider\Models\BoatProviderScanAccess;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Services\OperatorAuthService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
});

/**
 * Create a provider with scan access, PIN, and a boat-operator user.
 *
 * @return array{0: Provider, 1: string, 2: string}
 */
function makeOperatorScanAccess(string $key = 'mst-abc123', string $pin = '123456'): array
{
    $provider = Provider::factory()->create([
        'company_name' => 'Maddalena Sea Tours',
        'email' => 'operator-'.Str::lower(Str::random(8)).'@example.test',
        'contact_person' => 'Lucia Marino',
    ]);

    BoatProviderScanAccess::query()->create([
        'provider_id' => $provider->id,
        'scan_link' => "http://molofy.test/scan/providers/{$key}",
        'pin_encrypted' => $pin,
        'is_active' => true,
        'credential_version' => 1,
    ]);

    seedOperatorUser($provider);

    return [$provider, $key, $pin];
}

/**
 * Seed the boat-operator user linked to the provider (mirrors the demo seeder).
 */
function seedOperatorUser(Provider $provider): User
{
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

    return $user->refresh();
}

/**
 * Create a confirmed booking for today on a boat owned by the provider.
 */
function makeOperatorBooking(
    Provider $provider,
    array $bookingAttributes = [],
    array $departureAttributes = [],
): BoatBooking {
    $boat = Boat::factory()->for($provider)->create(['timezone' => 'UTC']);
    $experience = BoatExperience::factory()->for($boat)->create();
    $departure = BoatDeparture::factory()->for($experience, 'experience')->for($boat)->create([
        'departure_at' => now('UTC')->addHours(2)->seconds(0),
        'return_at' => now('UTC')->addHours(5)->seconds(0),
        'status' => 'open',
        ...$departureAttributes,
    ]);

    $booking = BoatBooking::factory()->for($departure, 'departure')->create([
        'booking_status' => 'confirmed',
        'booking_reference' => 'MLF-2026-OP001',
        ...$bookingAttributes,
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

    return $booking->refresh();
}

/**
 * Authenticate as the provider's boat operator user with a valid portal session.
 */
function actingAsOperator($test, Provider $provider, string $scanKey, int $version = 1): User
{
    $user = app(OperatorAuthService::class)->resolveOperatorUser($provider)
        ?? seedOperatorUser($provider);

    $test->actingAs($user)->withSession([
        'password_hash_web' => Auth::guard()->hashPasswordForCookie($user->getAuthPassword()),
        OperatorAuthService::SESSION_PROVIDER_ID => $provider->id,
        OperatorAuthService::SESSION_SCAN_KEY => $scanKey,
        OperatorAuthService::SESSION_CREDENTIAL_VERSION => $version,
    ]);

    return $user;
}

/**
 * Get the encrypted booking token encoded in its QR code.
 */
function operatorToken(BoatBooking $booking): string
{
    return (string) $booking->secure_token_encrypted;
}

/**
 * Get the URL-safe encrypted token used by the operator details page.
 */
function operatorUrlToken(BoatBooking $booking): string
{
    return rtrim(strtr(operatorToken($booking), '+/', '-_'), '=');
}

describe('operator portal login', function () {
    test('an unknown scan key returns 404', function () {
        $this->get(route('operator.login', ['scanKey' => 'missing-key']))
            ->assertNotFound();
    });

    test('the pin login page renders for an active scan link', function () {
        [, $key] = makeOperatorScanAccess();

        $this->get(route('operator.login', ['scanKey' => $key]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('operator/Login')
                ->where('scanKey', $key)
                ->where('companyName', 'Maddalena Sea Tours')
                ->where('pinLength', 6));
    });

    test('a wrong pin is rejected', function () {
        [, $key] = makeOperatorScanAccess();

        $this->from(route('operator.login', ['scanKey' => $key]))
            ->post(route('operator.login.submit', ['scanKey' => $key]), ['pin' => '000000'])
            ->assertRedirect(route('operator.login', ['scanKey' => $key]))
            ->assertSessionHasErrors('pin');
    });

    test('a valid pin opens the qr scanner and logs in a boat operator user', function () {
        [$provider, $key, $pin] = makeOperatorScanAccess();

        $this->post(route('operator.login.submit', ['scanKey' => $key]), ['pin' => $pin])
            ->assertRedirect(route('operator.qr', ['scanKey' => $key]));

        $this->assertAuthenticated();
        expect(auth()->user()?->hasRole(OperatorAuthService::ROLE_BOAT_OPERATOR))->toBeTrue()
            ->and(session(OperatorAuthService::SESSION_PROVIDER_ID))->toBe($provider->id)
            ->and(session(OperatorAuthService::SESSION_SCAN_KEY))->toBe($key)
            ->and(session(OperatorAuthService::SESSION_CREDENTIAL_VERSION))->toBe(1)
            ->and($provider->users()->where('users.id', auth()->id())->exists())->toBeTrue();
    });

    test('the shared dashboard renders for boat operators', function () {
        [$provider, $key, $pin] = makeOperatorScanAccess();

        $this->post(route('operator.login.submit', ['scanKey' => $key]), ['pin' => $pin]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('operator.scan_key', $key));
    });

    test('boat operators cannot open the departures admin page', function () {
        [$provider, $key] = makeOperatorScanAccess();
        actingAsOperator($this, $provider, $key);

        $this->get(route('departures.index'))->assertForbidden();
    });

    test('permission seeder assigns operator portal access to the boat operator role', function () {
        $role = Role::query()->where('name', OperatorAuthService::ROLE_BOAT_OPERATOR)->first();

        expect($role)->not->toBeNull()
            ->and($role->hasPermissionTo('Operator Portal Access'))->toBeTrue()
            ->and($role->hasPermissionTo('Departures View'))->toBeFalse();
    });

    test('too many wrong pin attempts are throttled', function () {
        [, $key] = makeOperatorScanAccess();
        RateLimiter::clear('operator-login:'.strtolower($key).'|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('operator.login.submit', ['scanKey' => $key]), ['pin' => '000000']);
        }

        $this->post(route('operator.login.submit', ['scanKey' => $key]), ['pin' => '000000'])
            ->assertStatus(429);
    });

    test('renewed credentials invalidate an existing portal session', function () {
        [$provider, $key] = makeOperatorScanAccess();
        actingAsOperator($this, $provider, $key, version: 1);

        $provider->scanAccess()->update([
            'credential_version' => 2,
            'pin_encrypted' => '654321',
        ]);

        $this->get(route('operator.qr', ['scanKey' => $key]))
            ->assertRedirect(route('operator.login', ['scanKey' => $key]));
    });

    test('a revoked scan key returns 404 on protected pages', function () {
        [$provider, $key] = makeOperatorScanAccess();
        actingAsOperator($this, $provider, $key);

        $provider->scanAccess()->update([
            'scan_link' => 'http://molofy.test/scan/providers/mst-renewed',
            'credential_version' => 2,
        ]);

        $this->get(route('operator.qr', ['scanKey' => $key]))
            ->assertNotFound();
    });

    test('guests cannot open protected portal pages', function () {
        [, $key] = makeOperatorScanAccess();

        $this->get(route('operator.qr', ['scanKey' => $key]))
            ->assertRedirect(route('operator.login', ['scanKey' => $key]));

        $this->get(route('operator.qr.show', [
            'scanKey' => $key,
            'bookingReference' => 'MLF-2026-OP001',
        ]))
            ->assertRedirect(route('operator.login', ['scanKey' => $key]));

        $this->get(route('operator.experiences', ['scanKey' => $key]))
            ->assertRedirect(route('operator.login', ['scanKey' => $key]));
    });
});

describe('operator portal dashboard and experiences', function () {
    test('the dashboard renders the operator boarding hub', function () {
        [$provider, $key] = makeOperatorScanAccess();
        actingAsOperator($this, $provider, $key);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('operator.scan_key', $key)
                ->where(
                    'auth.permissions',
                    fn ($permissions) => collect($permissions)->contains('Operator Portal Access'),
                ));
    });

    test('experiences list is scoped to the provider and date', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $other = Provider::factory()->create();
        actingAsOperator($this, $provider, $key);

        $ownBoat = Boat::factory()->for($provider)->create();
        $ownExperience = BoatExperience::factory()->for($ownBoat)->create();
        $ownDeparture = BoatDeparture::factory()->for($ownExperience, 'experience')->for($ownBoat)->create([
            'departure_at' => now()->setTime(10, 0),
            'return_at' => now()->setTime(13, 0),
        ]);

        $otherBoat = Boat::factory()->for($other)->create();
        $otherExperience = BoatExperience::factory()->for($otherBoat)->create();
        BoatDeparture::factory()->for($otherExperience, 'experience')->for($otherBoat)->create([
            'departure_at' => now()->setTime(11, 0),
            'return_at' => now()->setTime(14, 0),
        ]);

        $yesterdayBoat = Boat::factory()->for($provider)->create();
        $yesterdayExperience = BoatExperience::factory()->for($yesterdayBoat)->create();
        BoatDeparture::factory()->for($yesterdayExperience, 'experience')->for($yesterdayBoat)->create([
            'departure_at' => now()->subDay()->setTime(10, 0),
            'return_at' => now()->subDay()->setTime(13, 0),
        ]);

        $this->get(route('operator.experiences', [
            'scanKey' => $key,
            'date' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('operator/Experiences')
                ->has('departures', 1)
                ->where('departures.0.id', $ownDeparture->id));
    });
});

describe('operator portal qr lookup and check-in', function () {
    test('lookup succeeds for an eligible booking', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
        ])
            ->assertOk()
            ->assertJsonPath('booking.booking_reference', $booking->booking_reference)
            ->assertJsonPath('booking.guests', 2);
    });

    test('authenticated operators can open booking details after a successful lookup', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        actingAsOperator($this, $provider, $key);

        $this->get(route('operator.qr.show', [
            'scanKey' => $key,
            'bookingReference' => operatorUrlToken($booking),
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('operator/Booking')
                ->where('scanKey', $key)
                ->where('booking.booking_reference', $booking->booking_reference)
                ->where('booking.guests', 2)
                ->where('booking.items.0.id', $booking->items()->value('id'))
                ->where('booking.items.0.quantity', 2));
    });

    test('booking details still render after guests have been allowed in', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        BoatBookingCheckIn::query()->create([
            'booking_id' => $booking->id,
            'departure_id' => $booking->departure_id,
            'provider_id' => $provider->id,
            'scan_method' => 'qr',
            'guest_count' => 2,
            'seat_count' => 2,
            'checked_in_at' => now(),
        ]);
        actingAsOperator($this, $provider, $key);

        $this->get(route('operator.qr.show', [
            'scanKey' => $key,
            'bookingReference' => operatorUrlToken($booking),
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('operator/Booking')
                ->where('booking.booking_reference', $booking->booking_reference)
                ->where(
                    'booking.checked_in_at',
                    fn ($checkedInAt) => is_string($checkedInAt) && $checkedInAt !== '',
                ));
    });

    test('invalid booking details redirect to the scanner with the specific message', function () {
        [$provider, $key] = makeOperatorScanAccess();
        actingAsOperator($this, $provider, $key);

        $this->get(route('operator.qr.show', [
            'scanKey' => $key,
            'bookingReference' => 'MLF-2026-MISSING',
        ]))
            ->assertRedirect(route('operator.qr', ['scanKey' => $key]))
            ->assertSessionHas('error', __('No booking was found for this reference.'));

        $this->get(route('operator.qr', ['scanKey' => $key]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('operator/QrScan')
                ->where('lookupError', __('No booking was found for this reference.')));
    });

    test('lookup rejects a multiline demo qr payload', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        actingAsOperator($this, $provider, $key);

        $payload = implode("\n", [
            'MOLOFY BOARDING PASS (DEMO)',
            "Booking reference: {$booking->booking_reference}",
            'Boat: Demo',
        ]);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => $payload,
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.booking_reference.0',
                __('No booking was found for this reference.'),
            );
    });

    test('lookup succeeds for a boarding ticket qr code', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        app(BookingTicketService::class)->issue($booking);
        $payload = operatorToken($booking);
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => $payload,
        ])
            ->assertOk()
            ->assertJsonPath('booking.booking_reference', $booking->booking_reference);
    });

    test('operator portal checks in a booking using its url-safe encrypted token', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        actingAsOperator($this, $provider, $key);

        expect(operatorToken($booking))->toEndWith('=');

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
        ])->assertOk();

        $this->get(route('operator.qr.show', [
            'scanKey' => $key,
            'bookingReference' => operatorUrlToken($booking),
        ]))->assertOk();

        $this->postJson(route('operator.check-in', ['scanKey' => $key]), [
            'booking_reference' => operatorUrlToken($booking),
        ])->assertOk();

        $this->assertDatabaseCount('boat_booking_check_ins', 1);
    });

    test('operator portal rejects invalid and tampered encrypted qr codes', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        actingAsOperator($this, $provider, $key);

        $payload = json_decode(base64_decode(operatorToken($booking)), true);
        $payload['mac'] = str_repeat('0', 64);

        foreach ([
            'invalid',
            base64_encode(json_encode($payload)),
            Crypt::decryptString(operatorToken($booking)),
            Crypt::encryptString('unknown-booking-token'),
        ] as $invalid) {
            foreach (['operator.qr.lookup', 'operator.check-in'] as $route) {
                $this->postJson(route($route, ['scanKey' => $key]), [
                    'booking_reference' => $invalid,
                ])
                    ->assertUnprocessable()
                    ->assertJsonPath('errors.booking_reference.0', __('No booking was found for this reference.'));
            }

            $this->get(route('operator.qr.show', [
                'scanKey' => $key,
                'bookingReference' => rtrim(strtr($invalid, '+/', '-_'), '='),
            ]))
                ->assertRedirect(route('operator.qr', ['scanKey' => $key]))
                ->assertSessionHas('error', __('No booking was found for this reference.'));
        }

        $this->assertDatabaseCount('boat_booking_check_ins', 0);
    });

    test('lookup rejects a cancelled booking', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider, ['booking_status' => 'cancelled']);
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.booking_reference.0',
                __('This booking is not confirmed.'),
            );
    });

    test('operator portal rejects a plain booking reference', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        actingAsOperator($this, $provider, $key);

        foreach (['operator.qr.lookup', 'operator.check-in'] as $route) {
            $this->postJson(route($route, ['scanKey' => $key]), [
                'booking_reference' => $booking->booking_reference,
            ])
                ->assertUnprocessable()
                ->assertJsonPath(
                    'errors.booking_reference.0',
                    __('No booking was found for this reference.'),
                );
        }

        $this->get(route('operator.qr.show', [
            'scanKey' => $key,
            'bookingReference' => $booking->booking_reference,
        ]))
            ->assertRedirect(route('operator.qr', ['scanKey' => $key]))
            ->assertSessionHas('error', __('No booking was found for this reference.'));

        $this->assertDatabaseCount('boat_booking_check_ins', 0);
    });

    test('lookup rejects bookings for another provider', function (string $status) {
        [$provider, $key] = makeOperatorScanAccess();
        $other = Provider::factory()->create();
        $booking = makeOperatorBooking($other, ['booking_status' => $status]);
        actingAsOperator($this, $provider, $key);

        foreach (['operator.qr.lookup', 'operator.check-in'] as $route) {
            $this->postJson(route($route, ['scanKey' => $key]), [
                'booking_reference' => operatorToken($booking),
            ])
                ->assertUnprocessable()
                ->assertJsonPath(
                    'errors.booking_reference.0',
                    __('No booking was found for this reference.'),
                );
        }

        $this->get(route('operator.qr.show', [
            'scanKey' => $key,
            'bookingReference' => operatorUrlToken($booking),
        ]))
            ->assertRedirect(route('operator.qr', ['scanKey' => $key]))
            ->assertSessionHas('error', __('No booking was found for this reference.'));

        $this->assertDatabaseCount('boat_booking_check_ins', 0);
    })->with(['confirmed', 'cancelled']);

    test('operator lookup details and check-in share a rate limit per operator', function () {
        $this->freezeTime();
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        [$otherProvider, $otherKey] = makeOperatorScanAccess('mst-other');
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
        ])->assertOk();

        $this->get(route('operator.qr.show', [
            'scanKey' => $key,
            'bookingReference' => operatorUrlToken($booking),
        ]))->assertOk();

        for ($i = 0; $i < 118; $i++) {
            $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
                'booking_reference' => 'invalid',
            ])->assertUnprocessable();
        }

        foreach (['operator.qr.lookup', 'operator.check-in'] as $route) {
            $this->postJson(route($route, ['scanKey' => $key]), [
                'booking_reference' => operatorToken($booking),
            ])->assertTooManyRequests();
        }

        $this->get(route('operator.qr.show', [
            'scanKey' => $key,
            'bookingReference' => operatorUrlToken($booking),
        ]))->assertTooManyRequests();

        $this->assertDatabaseCount('boat_booking_check_ins', 0);

        actingAsOperator($this, $otherProvider, $otherKey);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $otherKey]), [
            'booking_reference' => 'invalid',
        ])->assertUnprocessable();
    });

    test('lookup rejects bookings that are not for today', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider, [], [
            'departure_at' => now('UTC')->addDay()->setTime(10, 0),
            'return_at' => now('UTC')->addDay()->setTime(13, 0),
        ]);
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.booking_reference.0',
                __('This departure is not scheduled for today.'),
            );
    });

    test('lookup rejects past departures', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider, [], [
            'departure_at' => now('UTC')->subHour(),
            'return_at' => now('UTC')->addHour(),
        ]);
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.booking_reference.0',
                __('This departure is already in the past.'),
            );
    });

    test('lookup rejects unconfirmed bookings', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider, ['booking_status' => 'pending_payment']);
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.booking_reference.0',
                __('This booking is not confirmed.'),
            );
    });

    test('lookup rejects bookings that are already checked in', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        BoatBookingCheckIn::query()->create([
            'booking_id' => $booking->id,
            'departure_id' => $booking->departure_id,
            'provider_id' => $provider->id,
            'scan_method' => 'qr',
            'guest_count' => 2,
            'seat_count' => 2,
            'checked_in_at' => now(),
        ]);
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.booking_reference.0',
                __('These guests have already been allowed in.'),
            );
    });

    test('lookup rejects an unknown booking reference with a specific message', function () {
        [$provider, $key] = makeOperatorScanAccess();
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.qr.lookup', ['scanKey' => $key]), [
            'booking_reference' => 'MLF-2026-MISSING',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.booking_reference.0',
                __('No booking was found for this reference.'),
            );
    });

    test('check-in creates an active boarding record', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        $item = $booking->items()->first();
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.check-in', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
        ])
            ->assertOk()
            ->assertJsonPath('booking.booking_reference', $booking->booking_reference)
            ->assertJsonPath('booking.items.0.id', $item?->id)
            ->assertJsonPath('booking.items.0.checked_in_quantity', 2);

        $checkIn = BoatBookingCheckIn::query()
            ->where('booking_id', $booking->id)
            ->whereNull('undone_at')
            ->first();

        expect($checkIn)->not->toBeNull()
            ->and($checkIn?->guest_count)->toBe(2)
            ->and($checkIn?->seat_count)->toBe(2);

        $this->assertDatabaseHas('boat_booking_check_in_items', [
            'check_in_id' => $checkIn?->id,
            'booking_item_id' => $item?->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('boat_booking_items', [
            'id' => $item?->id,
            'quantity' => 2,
        ]);
    });

    test('check-in stores reduced category quantities without changing booked quantities', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        $adult = $booking->items()->first();
        $child = BoatBookingItem::factory()->for($booking, 'booking')->create([
            'experience_category_id' => BoatExperienceCategory::factory()->create([
                'experience_id' => $booking->departure->experience_id,
            ])->id,
            'category_name_snapshot' => [
                'de' => 'Kind',
                'en' => 'Child',
                'it' => 'Bambino',
            ],
            'consumes_seat_snapshot' => true,
            'quantity' => 2,
            'cancelled_quantity' => 0,
            'unit_price' => '100.00',
            'line_total' => '200.00',
        ]);
        actingAsOperator($this, $provider, $key);

        $response = $this->postJson(route('operator.check-in', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
            'items' => [
                ['id' => $adult?->id, 'quantity' => 1],
                ['id' => $child->id, 'quantity' => 0],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('booking.guests', 4);

        $checkedInByItem = collect($response->json('booking.items'))
            ->pluck('checked_in_quantity', 'id');

        expect($checkedInByItem[$adult?->id] ?? null)->toBe(1)
            ->and($checkedInByItem[$child->id] ?? null)->toBe(0);

        $checkIn = BoatBookingCheckIn::query()
            ->where('booking_id', $booking->id)
            ->whereNull('undone_at')
            ->first();

        expect($checkIn)->not->toBeNull()
            ->and($checkIn?->guest_count)->toBe(1)
            ->and($checkIn?->seat_count)->toBe(1);

        expect(BoatBookingCheckInItem::query()
            ->where('check_in_id', $checkIn?->id)
            ->orderBy('booking_item_id')
            ->pluck('quantity', 'booking_item_id')
            ->all())->toBe([
                $adult?->id => 1,
                $child->id => 0,
            ]);

        $this->assertDatabaseHas('boat_booking_items', [
            'id' => $adult?->id,
            'quantity' => 2,
            'cancelled_quantity' => 0,
        ]);
        $this->assertDatabaseHas('boat_booking_items', [
            'id' => $child->id,
            'quantity' => 2,
            'cancelled_quantity' => 0,
        ]);
    });

    test('check-in rejects a quantity above the remaining booked quantity', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        $item = $booking->items()->first();
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.check-in', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
            'items' => [
                ['id' => $item?->id, 'quantity' => 3],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.items.0',
                __('Checked-in quantity cannot exceed the booked quantity.'),
            );

        expect(BoatBookingCheckIn::query()->where('booking_id', $booking->id)->exists())->toBeFalse();
    });

    test('check-in rejects a total of zero guests', function () {
        [$provider, $key] = makeOperatorScanAccess();
        $booking = makeOperatorBooking($provider);
        $item = $booking->items()->first();
        actingAsOperator($this, $provider, $key);

        $this->postJson(route('operator.check-in', ['scanKey' => $key]), [
            'booking_reference' => operatorToken($booking),
            'items' => [
                ['id' => $item?->id, 'quantity' => 0],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.items.0',
                __('Allow at least one guest in.'),
            );

        expect(BoatBookingCheckIn::query()->where('booking_id', $booking->id)->exists())->toBeFalse();
    });
});
