<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;
use Database\Seeders\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

beforeEach(function (): void {
    app()->setLocale('en');
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
});

/**
 * Create a verified platform admin with every permission.
 */
function makeDashboardAdmin(): User
{
    $user = User::factory()->create(['is_platform_admin' => true, 'email_verified_at' => now()]);
    $user->syncRoles(['platform_admin']);

    return $user;
}

/**
 * Create a departure on the given day.
 */
function makeDashboardDeparture(string $date = '2026-05-10'): BoatDeparture
{
    return BoatDeparture::factory()->create([
        'departure_at' => "{$date} 09:00:00",
        'return_at' => "{$date} 12:00:00",
    ]);
}

/**
 * Create a booking of two guests (100.00 total, 20.00 paid deposit).
 *
 * @param  array<string, mixed>  $attributes
 */
function makeDashboardBooking(array $attributes = [], ?BoatDeparture $departure = null): BoatBooking
{
    $departure ??= makeDashboardDeparture();

    $booking = BoatBooking::factory()->for($departure, 'departure')->create([
        'booking_status' => 'confirmed',
        ...$attributes,
    ]);

    BoatBookingItem::factory()->for($booking, 'booking')->create([
        'experience_category_id' => BoatExperienceCategory::factory()->create(['experience_id' => $departure->experience_id])->id,
        'quantity' => 2,
        'cancelled_quantity' => $booking->booking_status === 'cancelled' ? 2 : 0,
        'unit_price' => '50.00',
        'line_total' => '100.00',
        'deposit_allocated' => '20.00',
    ]);

    BoatPayment::factory()->for($booking, 'booking')->create([
        'status' => 'succeeded',
        'amount' => '20.00',
        'paid_at' => now(),
    ]);

    return $booking->refresh();
}

/**
 * Record a refund against the booking's deposit.
 */
function refundDashboardBooking(BoatBooking $booking, string $status = 'pending', string $amount = '20.00', ?string $source = null): BoatRefund
{
    $admin = makeDashboardAdmin();
    $cancellation = $source === null ? null : $booking->cancellations()->create([
        'cancellation_type' => 'full',
        'departure_id' => $booking->departure_id,
        'cancelled_by' => $admin->id,
        'cancellation_source' => $source,
        'reason' => 'Test',
        'within_free_period' => true,
        'cancelled_amount' => '100.00',
        'cancelled_deposit' => '20.00',
        'cancelled_balance' => '80.00',
        'refundable_amount' => $amount,
        'idempotency_key' => "cancel-{$booking->id}",
        'seats_released_at' => now(),
    ]);

    return BoatRefund::query()->create([
        'payment_id' => $booking->payments()->first()->id,
        'cancellation_id' => $cancellation?->id,
        'idempotency_key' => "refund-{$booking->id}",
        'amount' => $amount,
        'reason' => 'Test',
        'status' => $status,
        'initiated_by' => $admin->id,
    ]);
}

/**
 * Build dashboard filters for the whole of 2026.
 *
 * @param  array<string, mixed>  $filters
 * @return array<string, mixed>
 */
function dashboardFilters(array $filters = []): array
{
    return ['departure_from' => '2026-01-01', 'departure_to' => '2026-12-31', ...$filters];
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

describe('dashboard access', function () {
    test('users without booking access get no overview and cannot load data', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard')->missing('filterOptions'));
        $this->actingAs($user)->post(route('dashboard.filter'), dashboardFilters())->assertForbidden();
        $this->actingAs($user)->post(route('dashboard.export'), dashboardFilters())->assertForbidden();
    });

    test('the index renders the shell with providers and the current year', function () {
        $this->travelTo('2026-06-01');
        $booking = makeDashboardBooking();

        $this->actingAs(makeDashboardAdmin())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->missing('bookings')
                ->missing('overview')
                ->where('filterOptions.departure_from', '2026-01-01')
                ->where('filterOptions.departure_to', '2026-12-31')
                ->where('filterOptions.providers.0.value', (string) $booking->departure->boat->provider_id));
    });
});

describe('dashboard filter', function () {
    test('filter sums bookings, deposits, refunds and outstanding amounts', function () {
        $departure = makeDashboardDeparture();
        makeDashboardBooking(departure: $departure);
        makeDashboardBooking(['booking_status' => 'cancelled'], $departure);
        refundDashboardBooking(makeDashboardBooking(['booking_status' => 'cancelled'], $departure));
        refundDashboardBooking(makeDashboardBooking(['booking_status' => 'cancelled'], $departure), 'failed');
        makeDashboardBooking(['booking_status' => 'pending_payment'], $departure);
        makeDashboardBooking(['booking_status' => 'expired'], $departure);

        $this->actingAs(makeDashboardAdmin())
            ->post(route('dashboard.filter'), dashboardFilters())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('overview.bookings', 4)
                ->where('overview.total_value', 400)
                ->where('overview.deposits', 80)
                ->where('overview.refunds', 20)
                ->where('overview.refunded', 1)
                ->where('overview.outstanding', 80)
                ->where('overview.cancelled', 2)
                ->where('overview.currency', 'EUR')
                ->has('operators', 1)
                ->where('operators.0.id', $departure->boat->provider_id)
                ->where('operators.0.bookings', 4)
                ->where('operators.0.deposits', 80)
                ->has('bookings.data', 4));
    });

    test('filter returns zero totals for an empty period', function () {
        makeDashboardBooking();

        $this->actingAs(makeDashboardAdmin())
            ->post(route('dashboard.filter'), dashboardFilters(['departure_from' => '2027-01-01', 'departure_to' => '2027-12-31']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('overview.bookings', 0)
                ->where('overview.deposits', 0)
                ->where('operators.0.bookings', 0)
                ->has('bookings.data', 0));
    });

    test('filter limits results to the period and operator', function () {
        $inside = makeDashboardBooking(departure: makeDashboardDeparture('2026-05-10'));
        makeDashboardBooking(departure: makeDashboardDeparture('2026-05-11'));
        makeDashboardBooking(departure: makeDashboardDeparture('2026-07-01'));
        $providerId = $inside->departure->boat->provider_id;

        $this->actingAs(makeDashboardAdmin())
            ->post(route('dashboard.filter'), dashboardFilters(['departure_from' => '2026-05-01', 'departure_to' => '2026-05-11']))
            ->assertInertia(fn (Assert $page) => $page->where('overview.bookings', 2));

        $this->post(route('dashboard.filter'), dashboardFilters(['provider' => $providerId]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('overview.bookings', 1)
                ->has('operators', 1)
                ->where('operators.0.id', $providerId)
                ->has('bookings.data', 1)
                ->where('bookings.data.0.id', $inside->id));
    });

    test('search only narrows the bookings table', function () {
        makeDashboardBooking(['booking_reference' => 'MLF-2026-00001']);
        $match = makeDashboardBooking(['booking_reference' => 'MLF-2026-00002']);

        $this->actingAs(makeDashboardAdmin())
            ->post(route('dashboard.filter'), dashboardFilters(['search' => 'mlf-2026-00002', 'sort_by' => 'most_bookings']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('overview.bookings', 2)
                ->has('bookings.data', 1)
                ->where('bookings.data.0.id', $match->id));
    });

    test('bookings are sorted and paginated', function () {
        $busy = makeDashboardDeparture('2026-06-01');
        $quiet = makeDashboardDeparture('2026-05-01');
        $first = makeDashboardBooking(departure: $quiet);
        $second = makeDashboardBooking(departure: $busy);
        $cancelled = makeDashboardBooking(['booking_status' => 'cancelled'], $busy);
        $admin = makeDashboardAdmin();

        $ids = fn (string $sort): array => collect($this->actingAs($admin)
            ->post(route('dashboard.filter'), dashboardFilters(['sort_by' => $sort]))
            ->inertiaProps('bookings.data'))->pluck('id')->all();

        expect($ids('standard'))->toBe([$first->id, $second->id, $cancelled->id])
            ->and($ids('fewest_bookings'))->toBe([$first->id, $second->id, $cancelled->id])
            ->and($ids('most_bookings'))->toBe([$second->id, $cancelled->id, $first->id])
            ->and($ids('most_cancellations'))->toBe([$cancelled->id, $second->id, $first->id]);

        for ($i = 0; $i < 3; $i++) {
            makeDashboardBooking(departure: $busy);
        }

        $this->post(route('dashboard.filter'), dashboardFilters(['per_page' => 5, 'page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('bookings.total', 6)
                ->where('bookings.current_page', 2)
                ->has('bookings.data', 1));
    });

    test('booking rows show the refund and combined status', function (string $refund, string $amount, ?string $source, string $status) {
        $booking = makeDashboardBooking(['booking_status' => 'cancelled']);
        refundDashboardBooking($booking, $refund, $amount, $source);

        $this->actingAs(makeDashboardAdmin())
            ->post(route('dashboard.filter'), dashboardFilters())
            ->assertInertia(fn (Assert $page) => $page
                ->where('bookings.data.0.status', $status)
                ->where('bookings.data.0.refund_amount', (int) $amount)
                ->where('bookings.data.0.guests', 2));
    })->with([
        'pending' => ['pending', '20.00', null, 'refund_pending'],
        'refunded' => ['succeeded', '20.00', 'guest', 'refunded'],
        'partial' => ['succeeded', '10.00', null, 'partially_refunded'],
        'weather' => ['pending', '20.00', 'weather', 'refunded_weather'],
    ]);

    test('invalid filters are rejected', function (array $filters, string $field) {
        $this->actingAs(makeDashboardAdmin())
            ->post(route('dashboard.filter'), dashboardFilters($filters))
            ->assertSessionHasErrors($field);
    })->with([
        'missing start' => [['departure_from' => ''], 'departure_from'],
        'end before start' => [['departure_to' => '2025-12-31'], 'departure_to'],
        'unknown sort' => [['sort_by' => 'id'], 'sort_by'],
    ]);
});

describe('dashboard export', function () {
    test('export downloads every booking in the period with its refund', function () {
        makeDashboardBooking(['booking_reference' => 'MLF-2026-00001']);
        refundDashboardBooking(makeDashboardBooking(['booking_reference' => 'MLF-2026-00002', 'booking_status' => 'cancelled']));
        makeDashboardBooking(['booking_reference' => 'MLF-2027-00001'], makeDashboardDeparture('2027-02-01'));

        $response = $this->actingAs(makeDashboardAdmin())
            ->post(route('dashboard.export'), dashboardFilters(['search' => 'MLF-2026-00001']));

        $response->assertOk()->assertDownload();
        expect($response->headers->get('content-disposition'))->toContain('down-payments-');

        /** @var BinaryFileResponse $base */
        $base = $response->baseResponse;
        $content = (string) file_get_contents($base->getFile()->getPathname());
        $lines = array_values(array_filter(explode("\n", str_replace("\r\n", "\n", $content))));

        expect($lines)->toHaveCount(3)
            ->and($lines[0])->toContain('Refund')
            ->and($lines[2])->toContain('MLF-2026-00002')
            ->and($lines[2])->toContain('refund_pending');
    });
});
