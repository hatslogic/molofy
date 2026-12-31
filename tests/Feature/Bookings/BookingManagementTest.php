<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Notifications\BookingTemplateNotification;
use App\Modules\Booking\Services\BookingStateService;
use App\Modules\Core\Database\Seeders\EmailTemplateSeeder;
use App\Modules\Core\Models\EmailTemplate;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

beforeEach(function (): void {
    app()->setLocale('en');
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
});

/**
 * Create a verified platform admin with every permission.
 */
function makeBookingAdmin(): User
{
    $user = User::factory()->create(['is_platform_admin' => true, 'email_verified_at' => now()]);
    $user->syncRoles(['platform_admin']);

    return $user;
}

/**
 * Create a verified user holding only the given permissions.
 *
 * @param  list<string>  $permissions
 */
function makeBookingUser(array $permissions = []): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->givePermissionTo($permissions);

    return $user;
}

/**
 * Create a confirmed booking of two guests (100.00 total, 20.00 deposit) with a paid deposit.
 *
 * @param  array<string, mixed>  $attributes
 */
function makeBooking(array $attributes = [], ?BoatDeparture $departure = null, bool $paid = true): BoatBooking
{
    $departure ??= BoatDeparture::factory()->create();

    $booking = BoatBooking::factory()->for($departure, 'departure')->create([
        'booking_status' => 'confirmed',
        'locale' => 'de',
        ...$attributes,
    ]);

    BoatBookingItem::factory()->for($booking, 'booking')->create([
        'experience_category_id' => BoatExperienceCategory::factory()->create(['experience_id' => $departure->experience_id])->id,
        'quantity' => 2,
        'unit_price' => '50.00',
        'line_total' => '100.00',
        'deposit_allocated' => '20.00',
    ]);

    if ($paid) {
        BoatPayment::factory()->for($booking, 'booking')->create([
            'status' => 'succeeded',
            'amount' => '20.00',
            'paid_at' => now(),
        ]);
    }

    return $booking->refresh();
}

/**
 * Check a booking in through a QR scan.
 */
function checkIn(BoatBooking $booking): BoatBookingCheckIn
{
    return BoatBookingCheckIn::query()->create([
        'booking_id' => $booking->id,
        'departure_id' => $booking->departure_id,
        'provider_id' => $booking->departure->boat->provider_id,
        'scan_method' => 'qr',
        'guest_count' => 2,
        'seat_count' => 2,
        'checked_in_at' => now(),
    ]);
}

describe('bookings index and filter', function () {
    test('guests are redirected to login', function () {
        $this->get(route('bookings.index'))->assertRedirect(route('login'));
    });

    test('users without permission are forbidden', function () {
        $user = makeBookingUser();
        $booking = makeBooking();

        $this->actingAs($user)->get(route('bookings.index'))->assertForbidden();
        $this->actingAs($user)->post(route('bookings.filter'))->assertForbidden();
        $this->actingAs($user)->get(route('bookings.show', $booking))->assertForbidden();
    });

    test('the index renders the shell with filter options and no list', function () {
        $booking = makeBooking();

        $this->actingAs(makeBookingAdmin())
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bookings/Index')
                ->missing('bookings')
                ->has('filterOptions.experiences', 1)
                ->where('filterOptions.experiences.0.value', (string) $booking->departure->experience_id)
                ->has('filterOptions.providers', 1));
    });

    test('filter returns the paginated list with guest, amounts and statuses plus stats', function () {
        $booking = makeBooking();
        makeBooking(['booking_status' => 'cancelled'], paid: false);
        checkIn($booking);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.filter'), ['sort_by' => 'booking_reference', 'sort_order' => 'asc'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('bookings/Index')
                ->has('bookings.data', 2)
                ->where('bookings.total', 2)
                ->where('stats', ['total' => 2, 'confirmed' => 1, 'cancelled' => 1, 'checked_in' => 1, 'unresolved' => 0])
                ->has('bookings.data.0', fn (Assert $row) => $row
                    ->where('guest_email', fn (string $email) => $email !== '')
                    ->where('experience_title', 'Demo Trip')
                    ->etc()));
    });

    test('filter returns german experience titles when the locale is german', function () {
        makeBooking();
        $admin = makeBookingAdmin();
        $admin->update(['locale' => 'de']);

        $this->actingAs($admin)
            ->post(route('bookings.filter'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('bookings.data.0.experience_title', 'Demo-Ausflug'));
    });

    test('a booking row carries payment, entry and balance data', function () {
        $booking = makeBooking();

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.filter'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('bookings.data.0.id', $booking->id)
                ->where('bookings.data.0.payment_status', 'paid')
                ->where('bookings.data.0.entry_status', 'not_checked_in')
                ->where('bookings.data.0.guests', 2)
                ->where('bookings.data.0.deposit_paid', 20)
                ->where('bookings.data.0.balance_due', 80)
                ->where('bookings.data.0.needs_attention', false));
    });

    test('filter searches by reference and guest name case-insensitively', function () {
        $first = makeBooking(['booking_reference' => 'MLF-2026-00001']);
        $first->contactDetail->update(['first_name' => 'Anna', 'last_name' => 'Müller', 'email' => 'anna@example.test']);
        $second = makeBooking(['booking_reference' => 'MLF-2026-00002']);
        $second->contactDetail->update(['first_name' => 'Peter', 'last_name' => 'Weber', 'email' => 'peter@example.test']);

        $admin = makeBookingAdmin();

        $this->actingAs($admin)->post(route('bookings.filter'), ['search' => 'mlf-2026-00002'])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $second->id));

        $this->actingAs($admin)->post(route('bookings.filter'), ['search' => 'anna mü'])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $first->id));

        $this->actingAs($admin)->post(route('bookings.filter'), ['search' => 'PETER@EXAMPLE'])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $second->id));
    });

    test('filter narrows by booking, payment and entry status', function () {
        $paid = makeBooking();
        $pending = makeBooking(['booking_status' => 'pending_payment'], paid: false);
        $cancelled = makeBooking(['booking_status' => 'cancelled']);
        checkIn($paid);
        $admin = makeBookingAdmin();

        $this->actingAs($admin)->post(route('bookings.filter'), ['booking_status' => 'pending_payment'])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $pending->id));

        $this->actingAs($admin)->post(route('bookings.filter'), ['payment_status' => 'pending'])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $pending->id));

        $this->actingAs($admin)->post(route('bookings.filter'), ['payment_status' => 'paid', 'sort_by' => 'booking_reference'])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 2));

        $this->actingAs($admin)->post(route('bookings.filter'), ['entry_status' => 'checked_in'])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $paid->id));

        // Cancelled bookings are not "did not check in".
        $this->actingAs($admin)->post(route('bookings.filter'), ['entry_status' => 'not_checked_in'])
            ->assertInertia(fn (Assert $page) => $page
                ->has('bookings.data', 1)
                ->where('bookings.data.0.id', $pending->id)
                ->where('bookings.data.0.needs_attention', false));

        expect(app(BookingStateService::class)->entryStatus($cancelled->fresh()))->toBe('none');
    });

    test('filter derives refund and unresolved payment statuses', function () {
        $refunded = makeBooking();
        BoatRefund::query()->create([
            'payment_id' => $refunded->payments()->first()->id,
            'idempotency_key' => 'refund-1',
            'amount' => '20.00',
            'reason' => 'Test',
            'status' => 'succeeded',
            'initiated_by' => makeBookingAdmin()->id,
        ]);
        $unresolved = makeBooking(['booking_status' => 'payment_unresolved']);
        $admin = makeBookingAdmin();

        $this->actingAs($admin)->post(route('bookings.filter'), ['payment_status' => 'refunded'])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $refunded->id));

        $this->actingAs($admin)->post(route('bookings.filter'), ['payment_status' => 'examination_required'])
            ->assertInertia(fn (Assert $page) => $page
                ->has('bookings.data', 1)
                ->where('bookings.data.0.id', $unresolved->id)
                ->where('bookings.data.0.payment_status', 'examination_required'));
    });

    test('filter narrows by experience, provider and departure date', function () {
        $first = makeBooking();
        $second = makeBooking();
        $admin = makeBookingAdmin();

        $this->actingAs($admin)->post(route('bookings.filter'), ['experience' => $first->departure->experience_id])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $first->id));

        $this->actingAs($admin)->post(route('bookings.filter'), ['provider' => $second->departure->boat->provider_id])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $second->id));

        $second->departure->update(['departure_at' => now()->addMonths(2)->setTime(10, 0), 'return_at' => now()->addMonths(2)->setTime(13, 0)]);

        $this->actingAs($admin)->post(route('bookings.filter'), ['departure_from' => now()->addMonths(2)->format('Y-m-d'), 'departure_to' => now()->addMonths(2)->format('Y-m-d')])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $second->id));
    });

    test('filter narrows by a departure date range with open ends', function () {
        $soon = makeBooking(departure: BoatDeparture::factory()->create(['departure_at' => now()->addMonth()->setTime(9, 0), 'return_at' => now()->addMonth()->setTime(12, 0)]));
        $later = makeBooking(departure: BoatDeparture::factory()->create(['departure_at' => now()->addMonths(3)->setTime(9, 0), 'return_at' => now()->addMonths(3)->setTime(12, 0)]));
        $admin = makeBookingAdmin();
        $middle = now()->addMonths(2)->format('Y-m-d');

        $this->actingAs($admin)->post(route('bookings.filter'), ['departure_from' => $middle])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $later->id));

        $this->actingAs($admin)->post(route('bookings.filter'), ['departure_to' => $middle])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $soon->id));

        $this->actingAs($admin)->post(route('bookings.filter'), ['departure_from' => now()->format('Y-m-d'), 'departure_to' => now()->addMonths(4)->format('Y-m-d')])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 2));
    });

    test('filter searches by the trip title', function () {
        $first = makeBooking();
        $first->departure->experience->update(['title' => 'Sunset Island Cruise']);
        makeBooking();

        $this->actingAs(makeBookingAdmin())->post(route('bookings.filter'), ['search' => 'island cruise'])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 1)->where('bookings.data.0.id', $first->id));
    });

    test('stats stay global when list filters narrow the results', function () {
        $first = makeBooking();
        $first->departure->experience->update(['title' => 'Sunset Island Cruise']);
        makeBooking(['booking_status' => 'cancelled'], paid: false);
        makeBooking();

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.filter'), ['search' => 'island cruise'])
            ->assertInertia(fn (Assert $page) => $page
                ->has('bookings.data', 1)
                ->where('bookings.data.0.id', $first->id)
                ->where('stats', [
                    'total' => 3,
                    'confirmed' => 2,
                    'cancelled' => 1,
                    'checked_in' => 0,
                    'unresolved' => 0,
                ]));
    });

    test('filter and stats flag unresolved payments only on open bookings', function () {
        makeBooking(['booking_status' => 'payment_unresolved']);
        $failed = makeBooking(['booking_status' => 'pending_payment'], paid: false);
        BoatPayment::factory()->for($failed, 'booking')->create(['status' => 'failed', 'amount' => '20.00']);
        makeBooking(['booking_status' => 'pending_payment'], paid: false);
        $cancelled = makeBooking(['booking_status' => 'cancelled'], paid: false);
        BoatPayment::factory()->for($cancelled, 'booking')->create(['status' => 'failed', 'amount' => '20.00']);
        makeBooking();

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.filter'), ['unresolved_payment' => '1', 'sort_by' => 'booking_reference'])
            ->assertInertia(fn (Assert $page) => $page
                ->has('bookings.data', 2)
                ->where('bookings.data.0.needs_attention', true)
                ->where('bookings.data.1.needs_attention', true)
                ->where('stats.unresolved', 2)
                ->where('stats.total', 5));

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.filter'))
            ->assertInertia(fn (Assert $page) => $page->where('stats.total', 5)->where('stats.unresolved', 2));
    });

    test('filter sorts by the departure time', function () {
        $later = makeBooking(departure: BoatDeparture::factory()->create(['departure_at' => now()->addMonths(3)->setTime(9, 0), 'return_at' => now()->addMonths(3)->setTime(12, 0)]));
        $sooner = makeBooking(departure: BoatDeparture::factory()->create(['departure_at' => now()->addMonths(2)->setTime(9, 0), 'return_at' => now()->addMonths(2)->setTime(12, 0)]));

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.filter'), ['sort_by' => 'departure_at', 'sort_order' => 'asc'])
            ->assertInertia(fn (Assert $page) => $page
                ->where('bookings.data.0.id', $sooner->id)
                ->where('bookings.data.1.id', $later->id));
    });

    test('filter paginates with a bounded page size', function () {
        foreach (range(1, 7) as $unused) {
            makeBooking();
        }

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.filter'), ['per_page' => 5])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 5)->where('bookings.total', 7)->where('bookings.per_page', 5));
    });

    test('filter rejects unknown statuses and bad dates', function () {
        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.filter'), ['booking_status' => 'nope', 'departure_from' => '12/12/2026', 'departure_to' => '2026-01-01', 'unresolved_payment' => 'maybe'])
            ->assertSessionHasErrors(['booking_status.0', 'departure_from', 'unresolved_payment']);
    });

    test('filter rejects invalid list filters', function (array $payload, string $error) {
        $this->actingAs(makeBookingAdmin())
            ->from(route('bookings.index'))
            ->post(route('bookings.filter'), $payload)
            ->assertRedirect(route('bookings.index'))
            ->assertSessionHasErrors($error);
    })->with([
        'unknown sort column' => [['sort_by' => 'non_existent_column'], 'sort_by'],
        'unknown sort order' => [['sort_order' => 'sideways'], 'sort_order'],
        'search over 100 characters' => [['search' => str_repeat('a', 101)], 'search'],
        'page size below the minimum' => [['per_page' => 1], 'per_page'],
        'page size above the maximum' => [['per_page' => 100], 'per_page'],
    ]);

    test('filter accepts multiple statuses and experiences', function () {
        $pending = makeBooking(['booking_status' => 'pending_payment'], paid: false);
        $cancelled = makeBooking(['booking_status' => 'cancelled']);
        makeBooking(['booking_status' => 'confirmed']);
        $admin = makeBookingAdmin();

        $this->actingAs($admin)
            ->post(route('bookings.filter'), ['booking_status' => 'pending_payment,cancelled'])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 2));

        $this->actingAs($admin)
            ->post(route('bookings.filter'), [
                'experience' => [
                    $pending->departure->experience_id,
                    $cancelled->departure->experience_id,
                ],
            ])
            ->assertInertia(fn (Assert $page) => $page->has('bookings.data', 2));
    });
});

describe('bookings csv export', function () {
    /**
     * Download the export for the admin and return the raw CSV body.
     *
     * @param  array<string, mixed>  $filters
     */
    function exportContent(array $filters = []): string
    {
        $response = test()->actingAs(makeBookingAdmin())->post(route('bookings.export'), $filters);
        $response->assertOk();

        /** @var BinaryFileResponse $base */
        $base = $response->baseResponse;

        return (string) file_get_contents($base->getFile()->getPathname());
    }

    /**
     * Download the export for the admin and return the CSV lines.
     *
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    function exportLines(array $filters = []): array
    {
        return array_values(array_filter(explode("\n", str_replace("\r\n", "\n", exportContent($filters)))));
    }

    test('guests are redirected to login and users without permission are forbidden', function () {
        $this->post(route('bookings.export'))->assertRedirect(route('login'));
        $this->actingAs(makeBookingUser())->post(route('bookings.export'))->assertForbidden();
    });

    test('export downloads a csv with a header and one row per booking', function () {
        $booking = makeBooking(['booking_reference' => 'MLF-2026-00042']);
        $booking->contactDetail->update(['first_name' => 'Anna', 'last_name' => 'Müller', 'email' => 'anna@example.test']);

        $response = $this->actingAs(makeBookingAdmin())->post(route('bookings.export'));

        $response->assertOk()->assertDownload();
        expect($response->headers->get('content-type'))->toContain('text/csv')
            ->and($response->headers->get('content-disposition'))->toContain('bookings-');

        /** @var BinaryFileResponse $base */
        $base = $response->baseResponse;
        $content = (string) file_get_contents($base->getFile()->getPathname());
        $lines = array_values(array_filter(explode("\n", str_replace("\r\n", "\n", $content))));

        expect($content)->toStartWith("\xEF\xBB\xBF")
            ->and($lines)->toHaveCount(2)
            ->and($lines[0])->toContain('Booking Reference')
            ->and($lines[1])->toContain('MLF-2026-00042')
            ->and($lines[1])->toContain('Anna Müller')
            ->and($lines[1])->toContain('anna@example.test')
            ->and($lines[1])->toContain('Demo Trip');
    });

    test('export respects search and status filters', function () {
        makeBooking(['booking_reference' => 'MLF-2026-00001']);
        makeBooking(['booking_reference' => 'MLF-2026-00002', 'booking_status' => 'cancelled']);

        expect(exportLines(['search' => 'mlf-2026-00002']))->toHaveCount(2)
            ->and(exportLines(['booking_status' => 'cancelled'])[1])->toContain('MLF-2026-00002')
            ->and(exportLines(['booking_status' => 'expired']))->toHaveCount(1)
            ->and(exportLines())->toHaveCount(3);
    });

    test('export exports every match beyond the list page size', function () {
        foreach (range(1, 7) as $unused) {
            makeBooking();
        }

        expect(exportLines(['per_page' => 5]))->toHaveCount(8);
    });

    test('export flags unresolved payments', function () {
        makeBooking(['booking_status' => 'payment_unresolved']);

        expect(exportLines(['unresolved_payment' => '1'])[1])->toContain('examination_required')
            ->and(exportLines(['unresolved_payment' => '1'])[1])->toContain('Yes');
    });

    test('export neutralises spreadsheet formulas in guest fields', function () {
        $booking = makeBooking();
        $booking->contactDetail->update(['first_name' => '=HYPERLINK("http://evil.test")', 'last_name' => 'Guest']);

        expect(exportLines()[1])->toContain("'=HYPERLINK(");
    });

    test('export rejects invalid filters', function () {
        $this->actingAs(makeBookingAdmin())
            ->postJson(route('bookings.export'), ['booking_status' => 'nope'])
            ->assertUnprocessable();
    });
});

describe('booking details', function () {
    test('show renders the booking with guest, payment, abilities and history', function () {
        $booking = makeBooking();
        $admin = makeBookingAdmin();
        $booking->notes()->create(['user_id' => $admin->id, 'note' => 'Window seat please']);

        $this->actingAs($admin)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('booking/Show')
                ->where('booking.id', $booking->id)
                ->where('booking.booking_status', 'confirmed')
                ->where('booking.payment_status', 'paid')
                ->where('booking.payment.balance_due', 80)
                ->where('booking.guest.email', $booking->contactDetail->email)
                ->where('booking.abilities.can_cancel', true)
                ->where('booking.abilities.can_cancel_check_in', false)
                ->where('booking.notes.0.note', 'Window seat please')
                ->where('booking.timeline.0.type', fn (string $type) => in_array($type, ['booking_created', 'payment'], true))
                ->has('booking.timeline.0.data')
                ->has('booking.move_options', 0));
    });

    test('show lists other departures of the same experience with free seats as move options', function () {
        $booking = makeBooking();
        $other = BoatDeparture::factory()->create([
            'experience_id' => $booking->departure->experience_id,
            'departure_at' => now()->addMonths(2)->setTime(9, 0),
            'return_at' => now()->addMonths(2)->setTime(12, 0),
            'seat_limit' => 5,
        ]);

        $this->actingAs(makeBookingAdmin())
            ->get(route('bookings.show', $booking))
            ->assertInertia(fn (Assert $page) => $page
                ->has('booking.move_options', 1)
                ->where('booking.move_options.0.id', $other->id)
                ->where('booking.move_options.0.free_seats', 5)
                ->where('booking.move_options.0.return_time', '12:00'));
    });

    test('move options are hidden from users who cannot edit', function () {
        $booking = makeBooking();
        BoatDeparture::factory()->create([
            'experience_id' => $booking->departure->experience_id,
            'departure_at' => now()->addMonths(2)->setTime(9, 0),
            'return_at' => now()->addMonths(2)->setTime(12, 0),
        ]);

        $this->actingAs(makeBookingUser(['Bookings View']))
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('booking.move_options', 0));
    });
});

describe('booking actions permissions', function () {
    test('viewers cannot edit or cancel', function () {
        $booking = makeBooking();
        $viewer = makeBookingUser(['Bookings View']);

        $this->actingAs($viewer)->put(route('bookings.contact.update', $booking), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('bookings.move', $booking), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('bookings.resend-confirmation', $booking), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('bookings.resend-operator', $booking))->assertForbidden();
        $this->actingAs($viewer)->post(route('bookings.notes.store', $booking), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('bookings.check-in.cancel', $booking), [])->assertForbidden();
        $this->actingAs($viewer)->post(route('bookings.cancel', $booking), [])->assertForbidden();
    });

    test('editing does not include cancelling a booking', function () {
        $booking = makeBooking();

        $this->actingAs(makeBookingUser(['Bookings View', 'Bookings Edit']))
            ->post(route('bookings.cancel', $booking), ['cancellation_source' => 'guest', 'reason' => 'x'])
            ->assertForbidden();

        expect($booking->fresh()->booking_status)->toBe('confirmed');
    });

    test('the permission seeder assigns the booking permissions to platform_admin', function () {
        $admin = makeBookingAdmin();

        expect($admin->can('Bookings View'))->toBeTrue()
            ->and($admin->can('Bookings Edit'))->toBeTrue()
            ->and($admin->can('Bookings Cancel'))->toBeTrue()
            ->and(Permission::query()->whereIn('name', ['Bookings View', 'Bookings Edit', 'Bookings Cancel'])->count())->toBe(3);
    });
});

describe('booking contact, notes and check-in', function () {
    test('the guest contact details can be updated', function () {
        $booking = makeBooking();

        $this->actingAs(makeBookingAdmin())
            ->put(route('bookings.contact.update', $booking), [
                'first_name' => 'Anna',
                'last_name' => 'Schmidt',
                'email' => 'anna.schmidt@example.test',
                'mobile_number' => '+4915112345678',
            ])
            ->assertRedirect(route('bookings.show', $booking));

        expect($booking->contactDetail->fresh()->only(['first_name', 'last_name', 'email']))
            ->toBe(['first_name' => 'Anna', 'last_name' => 'Schmidt', 'email' => 'anna.schmidt@example.test']);
    });

    test('the contact update validates required fields and the email', function () {
        $booking = makeBooking();

        $this->actingAs(makeBookingAdmin())
            ->put(route('bookings.contact.update', $booking), ['email' => 'not-an-email'])
            ->assertSessionHasErrors(['first_name', 'last_name', 'email', 'mobile_number']);
    });

    test('an internal note is stored with its author', function () {
        $booking = makeBooking();
        $admin = makeBookingAdmin();

        $this->actingAs($admin)
            ->post(route('bookings.notes.store', $booking), ['note' => 'Guest wants to board in the morning'])
            ->assertRedirect(route('bookings.show', $booking));

        expect($booking->notes()->first()->only(['user_id', 'note']))
            ->toBe(['user_id' => $admin->id, 'note' => 'Guest wants to board in the morning']);
    });

    test('a note is required', function () {
        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.notes.store', makeBooking()), ['note' => ''])
            ->assertSessionHasErrors('note');
    });

    test('a check-in can be cancelled with a reason', function () {
        $booking = makeBooking();
        $checkIn = checkIn($booking);
        $admin = makeBookingAdmin();

        $this->actingAs($admin)
            ->post(route('bookings.check-in.cancel', $booking), ['reason' => 'Scanned By Mistake'])
            ->assertRedirect(route('bookings.show', $booking));

        $checkIn->refresh();
        expect($checkIn->undone_at)->not->toBeNull()
            ->and($checkIn->undone_by)->toBe($admin->id)
            ->and($checkIn->undo_reason)->toBe('Scanned By Mistake')
            ->and(app(BookingStateService::class)->entryStatus($booking->fresh(['checkIns'])))->toBe('not_checked_in');
    });

    test('an optional note is saved as an internal note when a check-in is cancelled', function () {
        $booking = makeBooking();
        checkIn($booking);
        $admin = makeBookingAdmin();

        $this->actingAs($admin)
            ->post(route('bookings.check-in.cancel', $booking), ['reason' => 'Scanned By Mistake', 'note' => 'Wrong QR code'])
            ->assertRedirect(route('bookings.show', $booking));

        expect($booking->notes()->first()->only(['user_id', 'note']))
            ->toBe(['user_id' => $admin->id, 'note' => 'Wrong QR code']);
    });

    test('cancelling a check-in needs a reason and an active check-in', function () {
        $booking = makeBooking();
        $admin = makeBookingAdmin();

        $this->actingAs($admin)
            ->post(route('bookings.check-in.cancel', $booking), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($admin)
            ->post(route('bookings.check-in.cancel', $booking), ['reason' => 'Mistake'])
            ->assertSessionHasErrors('reason');
    });
});

describe('moving a booking', function () {
    /**
     * Create another departure of the booking's experience.
     *
     * @param  array<string, mixed>  $attributes
     */
    function makeMoveTarget(BoatBooking $booking, array $attributes = []): BoatDeparture
    {
        return BoatDeparture::factory()->create([
            'experience_id' => $booking->departure->experience_id,
            'departure_at' => now()->addMonths(2)->setTime(9, 0),
            'return_at' => now()->addMonths(2)->setTime(12, 0),
            ...$attributes,
        ]);
    }

    test('a booking can be moved and the move is recorded', function () {
        $booking = makeBooking();
        $oldDepartureId = $booking->departure_id;
        $target = makeMoveTarget($booking);
        $admin = makeBookingAdmin();

        $this->actingAs($admin)
            ->post(route('bookings.move', $booking), ['departure_id' => $target->id, 'reason' => 'Weather forecast'])
            ->assertRedirect(route('bookings.show', $booking));

        expect($booking->fresh()->departure_id)->toBe($target->id);

        $move = $booking->moves()->first();
        expect($move->old_departure_id)->toBe($oldDepartureId)
            ->and($move->new_departure_id)->toBe($target->id)
            ->and($move->seat_count)->toBe(2)
            ->and($move->moved_by)->toBe($admin->id)
            ->and($move->reason)->toBe('Weather forecast');
    });

    test('an optional note is saved as an internal note when a booking is moved', function () {
        $booking = makeBooking();
        $target = makeMoveTarget($booking);
        $admin = makeBookingAdmin();

        $this->actingAs($admin)
            ->post(route('bookings.move', $booking), ['departure_id' => $target->id, 'reason' => 'Weather', 'note' => 'Guest called'])
            ->assertRedirect(route('bookings.show', $booking));

        expect($booking->notes()->first()->only(['user_id', 'note']))
            ->toBe(['user_id' => $admin->id, 'note' => 'Guest called']);
    });

    test('the guest gets the confirmation email again when requested on a move', function () {
        $this->seed(EmailTemplateSeeder::class);
        Notification::fake();
        $booking = makeBooking();
        $target = makeMoveTarget($booking);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.move', $booking), ['departure_id' => $target->id, 'reason' => 'Weather', 'notify_guest' => true])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertInertiaFlash('refresh_history', true);

        Notification::assertSentOnDemand(
            BookingTemplateNotification::class,
            fn (BookingTemplateNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === $booking->contactDetail->email,
        );
    });

    test('no email is sent on a move unless requested', function () {
        Notification::fake();
        $booking = makeBooking();
        $target = makeMoveTarget($booking);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.move', $booking), ['departure_id' => $target->id, 'reason' => 'Weather'])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertInertiaFlashMissing('refresh_history');

        Notification::assertNothingSent();
    });

    test('an active hold follows the booking to the new departure', function () {
        $booking = makeBooking(['booking_status' => 'pending_payment'], paid: false);
        $target = makeMoveTarget($booking);
        $hold = BoatBookingHold::query()->create([
            'booking_id' => $booking->id,
            'departure_id' => $booking->departure_id,
            'seat_count' => 2,
            'expires_at' => now()->addMinutes(15),
            'status' => 'active',
        ]);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.move', $booking), ['departure_id' => $target->id, 'reason' => 'Guest asked'])
            ->assertRedirect(route('bookings.show', $booking));

        expect($hold->fresh()->departure_id)->toBe($target->id);
    });

    test('a departure without enough free seats is rejected', function () {
        $booking = makeBooking();
        $target = makeMoveTarget($booking, ['seat_limit' => 1]);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.move', $booking), ['departure_id' => $target->id, 'reason' => 'Test'])
            ->assertSessionHasErrors('departure_id');

        expect($booking->fresh()->departure_id)->not->toBe($target->id)
            ->and($booking->moves()->count())->toBe(0);
    });

    test('seats of other bookings on the target departure are counted', function () {
        $booking = makeBooking();
        $target = makeMoveTarget($booking, ['seat_limit' => 3]);
        makeBooking(departure: $target);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.move', $booking), ['departure_id' => $target->id, 'reason' => 'Test'])
            ->assertSessionHasErrors('departure_id');
    });

    test('departures of another experience, closed or past departures are rejected', function () {
        $booking = makeBooking();
        $admin = makeBookingAdmin();
        $otherExperience = BoatDeparture::factory()->create(['departure_at' => now()->addMonths(2)->setTime(9, 0), 'return_at' => now()->addMonths(2)->setTime(12, 0)]);
        $closed = makeMoveTarget($booking, ['status' => 'closed', 'closed_at' => now()]);
        $past = makeMoveTarget($booking, ['departure_at' => now()->subWeek()->setTime(9, 0), 'return_at' => now()->subWeek()->setTime(12, 0)]);

        foreach ([$otherExperience, $closed, $past] as $target) {
            $this->actingAs($admin)
                ->post(route('bookings.move', $booking), ['departure_id' => $target->id, 'reason' => 'Test'])
                ->assertSessionHasErrors('departure_id');
        }
    });

    test('a checked-in or cancelled booking cannot be moved', function () {
        $checkedIn = makeBooking();
        checkIn($checkedIn);
        $cancelled = makeBooking(['booking_status' => 'cancelled']);
        $admin = makeBookingAdmin();

        foreach ([$checkedIn, $cancelled] as $booking) {
            $this->actingAs($admin)
                ->post(route('bookings.move', $booking), ['departure_id' => makeMoveTarget($booking)->id, 'reason' => 'Test'])
                ->assertSessionHasErrors('departure_id');
        }
    });

    test('the move requires a departure and a reason', function () {
        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.move', makeBooking()), [])
            ->assertSessionHasErrors(['departure_id', 'reason']);
    });
});

describe('resending emails', function () {
    beforeEach(function () {
        $this->seed(EmailTemplateSeeder::class);
        Notification::fake();
    });

    test('the first confirmation is sent to the guest and logged', function () {
        $booking = makeBooking();

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.resend-confirmation', $booking), ['type' => 'first'])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertInertiaFlash('refresh_history', true);

        Notification::assertSentOnDemand(
            BookingTemplateNotification::class,
            fn (BookingTemplateNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === $booking->contactDetail->email
                && $notification->subjectLine === "Buchungsbestätigung {$booking->booking_reference}",
        );

        $notification = $booking->notifications()->first();
        expect($notification->status)->toBe('queued')
            ->and($notification->recipient_type)->toBe('guest')
            ->and($notification->sent_at)->toBeNull();
    });

    test('the second confirmation uses the boarding details template', function () {
        $booking = makeBooking();

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.resend-confirmation', $booking), ['type' => 'second'])
            ->assertRedirect(route('bookings.show', $booking));

        Notification::assertSentOnDemand(
            BookingTemplateNotification::class,
            fn (BookingTemplateNotification $notification): bool => $notification->subjectLine === "Boarding-Details für {$booking->booking_reference}"
                && str_contains($notification->body, 'Demo-Pier 1'),
        );
    });

    test('the operator email goes to the provider', function () {
        $booking = makeBooking();
        $provider = $booking->departure->boat->provider;

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.resend-operator', $booking))
            ->assertRedirect(route('bookings.show', $booking))
            ->assertInertiaFlash('refresh_history', true);

        Notification::assertSentOnDemand(
            BookingTemplateNotification::class,
            fn (BookingTemplateNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === $provider->email,
        );
        expect($booking->notifications()->first()->provider_id)->toBe($provider->id);
    });

    test('resending can be repeated without hitting the deduplication key', function () {
        $booking = makeBooking();
        $admin = makeBookingAdmin();

        $this->actingAs($admin)->post(route('bookings.resend-confirmation', $booking), ['type' => 'first']);
        $this->actingAs($admin)->post(route('bookings.resend-confirmation', $booking), ['type' => 'first']);

        expect($booking->notifications()->count())->toBe(2);
    });

    test('resending is limited to five emails a minute', function () {
        $booking = makeBooking();
        $this->actingAs(makeBookingAdmin());

        foreach (range(1, 5) as $attempt) {
            $this->post(route('bookings.resend-confirmation', $booking), ['type' => 'first'])->assertRedirect();
        }

        $this->post(route('bookings.resend-operator', $booking))->assertTooManyRequests();

        expect($booking->notifications()->count())->toBe(5);
    });

    test('Markdown in the guest name is not rendered as a link', function () {
        $booking = makeBooking();
        $booking->contactDetail->update(['first_name' => '[Click](https://evil.example)', 'last_name' => '**Bold**']);
        EmailTemplate::query()->update(['subject' => 'Hello {{ guest_name }}', 'body' => 'Dear {{ guest_name }}, **welcome**']);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.resend-confirmation', $booking), ['type' => 'first']);

        Notification::assertSentOnDemand(
            BookingTemplateNotification::class,
            function (BookingTemplateNotification $notification, array $channels, object $notifiable): bool {
                $html = (string) $notification->toMail($notifiable)->render();

                expect($html)->not->toContain('href="https://evil.example"')
                    ->toContain('Hello [Click](https://evil.example) **Bold**')
                    ->toContain('Dear [Click](https://evil.example) **Bold**')
                    ->toMatch('/<strong[^>]*>welcome<\/strong>/')
                    ->and($notification->subjectLine)->toBe('Hello [Click](https://evil.example) **Bold**');

                return true;
            },
        );
    });

    test('a type is required and unconfirmed bookings are refused', function () {
        $admin = makeBookingAdmin();

        $this->actingAs($admin)
            ->post(route('bookings.resend-confirmation', makeBooking()), ['type' => 'third'])
            ->assertSessionHasErrors('type');

        $this->actingAs($admin)
            ->post(route('bookings.resend-confirmation', makeBooking(['booking_status' => 'pending_payment'])), ['type' => 'first'])
            ->assertStatus(422);

        Notification::assertNothingSent();
    });

    test('a missing template reports an error instead of sending', function () {
        $booking = makeBooking();
        EmailTemplate::query()->delete();

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.resend-confirmation', $booking), ['type' => 'first'])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertInertiaFlashMissing('refresh_history');

        Notification::assertNothingSent();
        expect($booking->notifications()->count())->toBe(0);
    });
});

describe('cancelling a booking', function () {
    beforeEach(function () {
        $this->seed(EmailTemplateSeeder::class);
        Notification::fake();
    });

    test('cancelling within the free period records the cancellation and a pending refund', function () {
        $booking = makeBooking(['free_cancel_until' => now()->addDays(5)]);
        $hold = BoatBookingHold::query()->create([
            'booking_id' => $booking->id,
            'departure_id' => $booking->departure_id,
            'seat_count' => 2,
            'expires_at' => now()->addHour(),
            'status' => 'active',
        ]);
        $admin = makeBookingAdmin();

        $this->actingAs($admin)
            ->post(route('bookings.cancel', $booking), ['cancellation_source' => 'guest', 'reason' => 'Guest is ill'])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertInertiaFlash('refresh_history', true);

        $booking->refresh();
        $cancellation = $booking->cancellations()->first();

        expect($booking->booking_status)->toBe('cancelled')
            ->and($booking->cancelled_at)->not->toBeNull()
            ->and($booking->items()->first()->cancelled_quantity)->toBe(2)
            ->and($hold->fresh()->status)->toBe('released')
            ->and($cancellation->cancellation_type)->toBe('full')
            ->and($cancellation->within_free_period)->toBeTrue()
            ->and((float) $cancellation->cancelled_amount)->toBe(100.0)
            ->and((float) $cancellation->cancelled_deposit)->toBe(20.0)
            ->and((float) $cancellation->refundable_amount)->toBe(20.0)
            ->and($cancellation->cancelled_by)->toBe($admin->id)
            ->and($cancellation->cancellationItems()->first()->released_seats)->toBe(2);

        $refund = BoatRefund::query()->where('cancellation_id', $cancellation->id)->sole();
        expect($refund->status)->toBe('pending')
            ->and((float) $refund->amount)->toBe(20.0)
            ->and($refund->initiated_by)->toBe($admin->id);

        Notification::assertSentOnDemand(
            BookingTemplateNotification::class,
            fn (BookingTemplateNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === $booking->contactDetail->email
                && str_starts_with($notification->subjectLine, 'Stornierung'),
        );
    });

    test('cancelling after the free period does not refund a guest cancellation', function () {
        $booking = makeBooking(['free_cancel_until' => now()->subDay()]);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.cancel', $booking), ['cancellation_source' => 'guest', 'reason' => 'Changed plans'])
            ->assertRedirect(route('bookings.show', $booking));

        $cancellation = $booking->cancellations()->first();
        expect($booking->fresh()->booking_status)->toBe('cancelled')
            ->and($cancellation->within_free_period)->toBeFalse()
            ->and((float) $cancellation->refundable_amount)->toBe(0.0)
            ->and(BoatRefund::query()->count())->toBe(0);
    });

    test('an operator or weather cancellation refunds even after the free period', function () {
        $booking = makeBooking(['free_cancel_until' => now()->subDay()]);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.cancel', $booking), ['cancellation_source' => 'weather', 'reason' => 'Storm'])
            ->assertRedirect(route('bookings.show', $booking));

        expect((float) BoatRefund::query()->sole()->amount)->toBe(20.0);
    });

    test('an unpaid booking is cancelled without a refund', function () {
        $booking = makeBooking(['booking_status' => 'pending_payment'], paid: false);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.cancel', $booking), ['cancellation_source' => 'guest', 'reason' => 'No payment'])
            ->assertRedirect(route('bookings.show', $booking));

        expect($booking->fresh()->booking_status)->toBe('cancelled')
            ->and(BoatRefund::query()->count())->toBe(0);
    });

    test('cancellation dispatches the booking after its status is updated', function () {
        Event::fake([BookingCancelled::class]);

        $booking = makeBooking();

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.cancel', $booking), ['cancellation_source' => 'guest', 'reason' => 'Changed plans'])
            ->assertRedirect(route('bookings.show', $booking));

        Event::assertDispatched(
            BookingCancelled::class,
            fn (BookingCancelled $event): bool => $event->booking->is($booking)
                && $event->booking->booking_status === 'cancelled',
        );
    });

    test('a cancelled booking cannot be cancelled again', function () {
        $booking = makeBooking(['booking_status' => 'cancelled']);

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.cancel', $booking), ['cancellation_source' => 'guest', 'reason' => 'Again'])
            ->assertSessionHasErrors('reason');

        expect($booking->cancellations()->count())->toBe(0);
    });

    test('the cancellation needs a valid source and a reason', function () {
        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.cancel', makeBooking()), ['cancellation_source' => 'alien'])
            ->assertSessionHasErrors(['cancellation_source', 'reason']);
    });

    test('a partial cancellation keeps the remaining tickets and queues a pending refund', function () {
        $booking = makeBooking(['free_cancel_until' => now()->addDays(5)]);
        $item = $booking->items()->first();
        $admin = makeBookingAdmin();

        $this->actingAs($admin)
            ->post(route('bookings.cancel', $booking), [
                'cancellation_type' => 'partial',
                'cancellation_source' => 'guest',
                'reason' => 'One guest cannot come',
                'items' => [['id' => $item->id, 'quantity' => 1]],
            ])
            ->assertRedirect(route('bookings.show', $booking));

        $booking->refresh();
        $cancellation = $booking->cancellations()->first();

        expect($booking->booking_status)->toBe('partially_cancelled')
            ->and($booking->cancelled_at)->toBeNull()
            ->and($item->fresh()->cancelled_quantity)->toBe(1)
            ->and((float) $booking->total_amount)->toBe(50.0)
            ->and($cancellation->cancellation_type)->toBe('partial')
            ->and((float) $cancellation->cancelled_amount)->toBe(50.0)
            ->and((float) $cancellation->cancelled_deposit)->toBe(10.0)
            ->and((float) $cancellation->refundable_amount)->toBe(10.0);

        $refund = BoatRefund::query()->where('cancellation_id', $cancellation->id)->sole();
        expect($refund->status)->toBe('pending')
            ->and((float) $refund->amount)->toBe(10.0);
    });

    test('a second partial cancellation is rejected and the remaining tickets can still be cancelled in full', function () {
        $booking = makeBooking(['free_cancel_until' => now()->addDays(5)]);
        $item = $booking->items()->first();

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.cancel', $booking), [
                'cancellation_type' => 'partial',
                'cancellation_source' => 'guest',
                'reason' => 'One guest cannot come',
                'items' => [['id' => $item->id, 'quantity' => 1]],
            ])
            ->assertRedirect(route('bookings.show', $booking));

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.cancel', $booking), [
                'cancellation_type' => 'partial',
                'cancellation_source' => 'guest',
                'reason' => 'Another guest cannot come',
                'items' => [['id' => $item->id, 'quantity' => 1]],
            ])
            ->assertSessionHasErrors('cancellation_type');

        $this->actingAs(makeBookingAdmin())
            ->post(route('bookings.cancel', $booking), [
                'cancellation_type' => 'full',
                'cancellation_source' => 'guest',
                'reason' => 'Cancel the rest',
            ])
            ->assertRedirect(route('bookings.show', $booking));

        expect($booking->fresh()->booking_status)->toBe('cancelled')
            ->and($item->fresh()->cancelled_quantity)->toBe(2)
            ->and($booking->cancellations()->count())->toBe(2)
            ->and((float) $booking->cancellations()->where('cancellation_type', 'full')->sole()->cancelled_amount)->toBe(50.0);
    });
});
