<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Services\BookingTicketService;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Payments\Models\BoatPayment;
use Carbon\CarbonInterface;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

const DEPARTURE_PERMISSIONS = ['Departures View', 'Departures Edit', 'Bookings Cancel'];

/**
 * Use English text and create a user with departure permissions before each test.
 */
beforeEach(function () {
    app()->setLocale('en');
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->user = User::factory()->create();
    $this->user->givePermissionTo(DEPARTURE_PERMISSIONS);
});

/**
 * Create a departure for an experience at a Europe/Rome local time.
 *
 * @param  array<string, mixed>  $overrides
 */
function departureAt(BoatExperience $experience, string $localTime, array $overrides = []): BoatDeparture
{
    $start = Carbon::parse($localTime, 'Europe/Rome')->utc();

    return BoatDeparture::factory()->create(array_merge([
        'experience_id' => $experience->id,
        'boat_id' => $experience->boat_id,
        'departure_at' => $start,
        'return_at' => $start->copy()->addHours(3),
        'physical_capacity' => 12,
        'seat_limit' => 10,
    ], $overrides));
}

/**
 * Book seats on a departure with the given booking status.
 */
function bookSeats(BoatDeparture $departure, int $quantity, string $status = 'confirmed', int $cancelled = 0): void
{
    $booking = BoatBooking::factory()->create([
        'departure_id' => $departure->id,
        'booking_status' => $status,
    ]);

    BoatBookingItem::factory()->create([
        'booking_id' => $booking->id,
        'experience_category_id' => BoatExperienceCategory::factory()->create([
            'experience_id' => $departure->experience_id,
        ])->id,
        'quantity' => $quantity,
        'cancelled_quantity' => $cancelled,
        'line_total' => $quantity * 100,
    ]);
}

/**
 * Create an active seat hold on a departure.
 */
function holdSeats(BoatDeparture $departure, int $seats, ?CarbonInterface $expiresAt = null): void
{
    BoatBookingHold::query()->create([
        'booking_id' => BoatBooking::factory()->create(['departure_id' => $departure->id])->id,
        'departure_id' => $departure->id,
        'seat_count' => $seats,
        'expires_at' => $expiresAt ?? now()->addMinutes(10),
        'status' => 'active',
    ]);
}

/**
 * Request filtered departures data for a boat and month as the test user.
 *
 * @param  array<string, mixed>  $filters
 */
function departuresPage(BoatExperience $experience, array $filters = []): TestResponse
{
    return test()->actingAs(test()->user)->post(route('departures.filter'), array_merge([
        'boat' => $experience->boat_id,
        'month' => '2027-01',
    ], $filters));
}

/**
 * Request filtered bookings for a departure as the test user.
 *
 * @param  array<string, mixed>  $filters
 */
function departureBookings(BoatDeparture $departure, array $filters = []): TestResponse
{
    return test()->actingAs(test()->user)->post(route('departures.bookings.filter', $departure), $filters);
}

/**
 * Build a close request payload with the given cancellation choice and a reason.
 *
 * @return array{cancel_bookings: bool, closure_reason: string}
 */
function closePayload(bool $cancel): array
{
    return ['cancel_bookings' => $cancel, 'closure_reason' => 'Bad weather'];
}

/**
 * Requests for every departures route, used by guest and permission denial tests.
 *
 * @return list<Closure(): TestResponse>
 */
function departureRouteRequests(BoatDeparture $departure): array
{
    return [
        fn (): TestResponse => test()->get(route('departures.index')),
        fn (): TestResponse => test()->post(route('departures.filter'), ['month' => '2027-01']),
        fn (): TestResponse => test()->get(route('departures.show', $departure)),
        fn (): TestResponse => test()->post(route('departures.bookings.filter', $departure)),
        fn (): TestResponse => test()->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 5]),
        fn (): TestResponse => test()->post(route('departures.close', $departure), closePayload(false)),
        fn (): TestResponse => test()->post(route('departures.reopen', $departure)),
    ];
}

/**
 * Guests are sent to login from every departures route.
 */
test('guests cannot access departures', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');

    foreach (departureRouteRequests($departure) as $request) {
        $request()->assertRedirect(route('login'));
    }
});

/**
 * Users without departure permissions receive 403 on every departures route.
 */
test('users without departure permissions are forbidden', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    $this->actingAs(User::factory()->create());

    foreach (departureRouteRequests($departure) as $request) {
        $request()->assertForbidden();
    }
});

/**
 * Departures View allows reading; Departures Edit is required for mutations.
 */
test('users with only Departures View cannot mutate departures', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('Departures View');

    $this->actingAs($viewer)->get(route('departures.index'))->assertOk();
    $this->actingAs($viewer)->get(route('departures.show', $departure))->assertOk();
    $this->actingAs($viewer)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 8])->assertForbidden();
    $this->actingAs($viewer)->post(route('departures.close', $departure), closePayload(false))->assertForbidden();
    $this->actingAs($viewer)->post(route('departures.reopen', $departure))->assertForbidden();
});

/**
 * Closing with cancel_bookings requires Bookings Cancel in addition to Departures Edit.
 */
test('closing with booking cancellation requires Bookings Cancel', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    bookSeats($departure, 2);

    $editor = User::factory()->create();
    $editor->givePermissionTo(['Departures View', 'Departures Edit']);

    $this->actingAs($editor)
        ->post(route('departures.close', $departure), closePayload(true))
        ->assertForbidden();

    expect($departure->fresh()->status)->toBe('open');
});

/**
 * The page shell opens on the first active boat and the current month; data loads via filter.
 */
test('departures page defaults to the first boat and current month', function () {
    $experience = BoatExperience::factory()->create();

    $this->actingAs($this->user)
        ->get(route('departures.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('departures/Index')
            ->has('boats', 1)
            ->where('boats.0.id', $experience->boat_id)
            ->where('filters.boat', $experience->boat_id)
            ->where('filters.month', Carbon::now('Europe/Rome')->format('Y-m'))
            ->where('filters.view', 'calendar')
            ->where('experiences', [])
            ->where('departures', [])
            ->where('list', null));

    $this->actingAs($this->user)
        ->post(route('departures.filter'), [
            'boat' => $experience->boat_id,
            'month' => Carbon::now('Europe/Rome')->format('Y-m'),
        ])
        ->assertInertia(fn (Assert $page) => $page
            ->component('departures/Index')
            ->has('experiences', 1)
            ->where('filters.boat', $experience->boat_id)
            ->where('departures', []));
});

/**
 * The experience filter keeps only that experience's departures, and rejects other boats' experiences.
 */
test('experience filter restricts departures', function () {
    $experience = BoatExperience::factory()->create();
    $other = BoatExperience::factory()->create(['boat_id' => $experience->boat_id]);
    departureAt($experience, '2027-01-10 09:00');
    departureAt($other, '2027-01-11 09:00');

    departuresPage($experience)->assertInertia(fn (Assert $page) => $page->has('departures', 2));

    departuresPage($experience, ['experience' => $other->id])
        ->assertInertia(fn (Assert $page) => $page
            ->has('departures', 1)
            ->where('departures.0.date', '2027-01-11'));

    $foreign = BoatExperience::factory()->create();

    departuresPage($experience, ['experience' => $foreign->id])->assertSessionHasErrors('experience');
});

/**
 * Departures map to available, limited, sold out and closed, counting only live seat usage.
 */
test('departure status reflects seats left and departure state', function () {
    $experience = BoatExperience::factory()->create();

    departureAt($experience, '2027-01-05 09:00');

    $limited = departureAt($experience, '2027-01-06 09:00');
    bookSeats($limited, 8);

    $soldOut = departureAt($experience, '2027-01-07 09:00');
    bookSeats($soldOut, 10);

    departureAt($experience, '2027-01-08 09:00', ['status' => 'closed', 'closed_at' => now()]);
    departureAt($experience, '2027-01-09 09:00', ['status' => 'cancelled']);

    $cancelledSeats = departureAt($experience, '2027-01-12 09:00');
    bookSeats($cancelledSeats, 10, cancelled: 9);

    departuresPage($experience)->assertInertia(fn (Assert $page) => $page
        ->where('departures.0.status', 'available')
        ->where('departures.0.remaining', 10)
        ->where('departures.1.status', 'limited')
        ->where('departures.1.remaining', 2)
        ->where('departures.2.status', 'sold_out')
        ->where('departures.2.remaining', 0)
        ->where('departures.3.status', 'closed')
        ->where('departures.4.status', 'closed')
        ->where('departures.5.status', 'available')
        ->where('departures.5.remaining', 9));
});

/**
 * Only unexpired active holds and seat-consuming bookings reduce the seats left.
 */
test('holds and unpaid bookings affect remaining seats correctly', function () {
    $experience = BoatExperience::factory()->create();
    $departure = departureAt($experience, '2027-01-05 09:00');

    holdSeats($departure, 3);
    holdSeats($departure, 4, now()->subMinute());
    bookSeats($departure, 2);
    bookSeats($departure, 5, 'pending_payment');
    bookSeats($departure, 1, 'cancelled');

    departuresPage($experience)->assertInertia(fn (Assert $page) => $page
        ->where('departures.0.booked', 2)
        ->where('departures.0.held', 3)
        ->where('departures.0.remaining', 5));
});

test('payment unresolved bookings reduce remaining seats', function () {
    $experience = BoatExperience::factory()->create();
    $departure = departureAt($experience, '2027-01-05 09:00');

    bookSeats($departure, 3, 'payment_unresolved');

    departuresPage($experience)->assertInertia(fn (Assert $page) => $page
        ->where('departures.0.remaining', 7));
});

/**
 * The month window follows the boat timezone, so late-night departures land on the local day.
 */
test('month window uses the boat timezone', function () {
    $experience = BoatExperience::factory()->create();
    departureAt($experience, '2027-01-31 23:30', [
        'return_at' => Carbon::parse('2027-02-01 00:15', 'Europe/Rome')->utc(),
    ]);
    departureAt($experience, '2027-02-01 00:30');

    departuresPage($experience, ['month' => '2027-01'])
        ->assertInertia(fn (Assert $page) => $page
            ->has('departures', 1)
            ->where('departures.0.date', '2027-01-31')
            ->where('departures.0.start_time', '23:30'));

    departuresPage($experience, ['month' => '2027-02'])
        ->assertInertia(fn (Assert $page) => $page
            ->has('departures', 1)
            ->where('departures.0.date', '2027-02-01'));
});

/**
 * Calendar month changes can be posted without putting filters in the URL.
 */
test('departures filters can be posted', function () {
    $experience = BoatExperience::factory()->create();
    departureAt($experience, '2027-02-10 09:00');

    departuresPage($experience, ['month' => '2027-02'])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('departures/Index')
            ->where('filters.month', '2027-02')
            ->where('filters.boat', $experience->boat_id)
            ->has('departures', 1)
            ->where('departures.0.seat_limit', 10)
            ->where('departures.0.date', '2027-02-10'));
});

/**
 * The list view returns a paginated page with seat counts, operator and active check-ins only.
 */
test('list view returns departures with seat counts and check-ins', function () {
    $experience = BoatExperience::factory()->create();
    $departure = departureAt($experience, '2027-01-05 09:00');
    departureAt($experience, '2027-02-05 09:00');
    bookSeats($departure, 4);

    $booking = BoatBooking::query()->where('departure_id', $departure->id)->sole();
    $checkIn = [
        'booking_id' => $booking->id,
        'departure_id' => $departure->id,
        'provider_id' => $experience->boat->provider_id,
        'scan_method' => 'manual',
        'guest_count' => 2,
        'seat_count' => 2,
        'checked_in_at' => now(),
    ];
    BoatBookingCheckIn::query()->create($checkIn);
    BoatBookingCheckIn::query()->create(array_merge($checkIn, [
        'seat_count' => 1,
        'undone_at' => now(),
        'undone_by' => $this->user->id,
        'undo_reason' => 'Mistake',
    ]));

    departuresPage($experience, ['view' => 'list'])
        ->assertInertia(fn (Assert $page) => $page
            ->where('departures', [])
            ->where('list.total', 2)
            ->where('list.data.0.booked', 4)
            ->where('list.data.0.checked_in', 2)
            ->where('list.data.0.operator', $experience->boat->provider->company_name)
            ->where('list.data.0.date', '2027-01-05'));
});

/**
 * Searching by booking reference or guest name keeps only departures holding a matching booking.
 */
test('list view search filters departures by booking', function () {
    $experience = BoatExperience::factory()->create();
    $match = departureAt($experience, '2027-01-05 09:00');
    $other = departureAt($experience, '2027-01-06 09:00');
    bookSeats($match, 1);
    bookSeats($other, 1);

    $booking = BoatBooking::query()->where('departure_id', $match->id)->sole();
    $booking->update(['booking_reference' => 'BK-FINDME1']);
    $other->bookings()->sole()->contactDetail->update(['first_name' => 'Zed']);

    departuresPage($experience, ['view' => 'list', 'search' => 'findme'])
        ->assertInertia(fn (Assert $page) => $page
            ->where('list.total', 1)
            ->where('list.data.0.id', $match->id));

    departuresPage($experience, ['view' => 'list', 'search' => 'zed'])
        ->assertInertia(fn (Assert $page) => $page
            ->where('list.total', 1)
            ->where('list.data.0.id', $other->id));
});

/**
 * Calendar departures include the capacity and action flags used by the day modal.
 */
test('calendar departures include management flags for the modal', function () {
    $experience = BoatExperience::factory()->create();
    $departure = departureAt($experience, '2027-01-05 09:00');
    bookSeats($departure, 4);

    departuresPage($experience)->assertInertia(fn (Assert $page) => $page
        ->has('departures', 1)
        ->where('departures.0.id', $departure->id)
        ->where('departures.0.boat_id', $experience->boat_id)
        ->where('departures.0.experience_id', $experience->id)
        ->where('departures.0.boat_capacity', 12)
        ->where('departures.0.can_adjust', true)
        ->where('departures.0.can_reopen', false)
        ->where('departures.0.can_cancel_bookings', true)
        ->where('departures.0.date_reached', false)
        ->where('departures.0.closure_reason', null)
        ->where('departures.0.booked', 4)
        ->where('departures.0.remaining', 6));
});

/**
 * The details page returns the departure summary with capacity, seats held and the local schedule.
 */
test('departure details return the seat summary', function () {
    $experience = BoatExperience::factory()->create();
    $departure = departureAt($experience, '2027-01-05 09:00');
    bookSeats($departure, 4);

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page
            ->component('departures/Show')
            ->where('departure.id', $departure->id)
            ->where('departure.boat_capacity', 12)
            ->where('departure.seat_limit', 10)
            ->where('departure.booked', 4)
            ->where('departure.remaining', 6)
            ->where('departure.start_time', '09:00')
            ->where('departure.operator', $experience->boat->provider->company_name)
            ->where('bookings.total', 1));
});

/**
 * Bookings list guests net of cancellations, the refundable total and only this departure's bookings.
 */
test('departure details list its bookings with guests and refunds', function () {
    $experience = BoatExperience::factory()->create();
    $departure = departureAt($experience, '2027-01-05 09:00');
    bookSeats($departure, 5, 'partially_cancelled', 2);
    bookSeats(departureAt($experience, '2027-01-06 09:00'), 1);

    $booking = $departure->bookings()->sole();
    BoatBookingCancellation::query()->create([
        'booking_id' => $booking->id,
        'cancellation_type' => 'partial',
        'departure_id' => $departure->id,
        'cancelled_by' => $this->user->id,
        'cancellation_source' => 'guest',
        'reason' => 'Changed plans',
        'within_free_period' => true,
        'cancelled_amount' => 40,
        'cancelled_deposit' => 8,
        'cancelled_balance' => 32,
        'refundable_amount' => 8,
        'idempotency_key' => 'test-cancellation',
        'seats_released_at' => now(),
    ]);

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page
            ->where('bookings.total', 1)
            ->where('bookings.data.0.booking_reference', $booking->booking_reference)
            ->where('bookings.data.0.guests', 3)
            ->where('bookings.data.0.refund_amount', '8.00')
            ->where('bookings.data.0.status', 'partially_cancelled'));
});

/**
 * Searching bookings matches the booking reference or the guest name.
 */
test('departure details search filters bookings', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    bookSeats($departure, 1);
    bookSeats($departure, 1);

    $first = $departure->bookings()->orderBy('id')->first();
    $first->update(['booking_reference' => 'BK-FINDME1']);
    $departure->bookings()->orderByDesc('id')->first()->contactDetail->update(['first_name' => 'Zed']);

    departureBookings($departure, ['search' => 'findme'])
        ->assertInertia(fn (Assert $page) => $page
            ->where('bookings.total', 1)
            ->where('bookings.data.0.id', $first->id));

    departureBookings($departure, ['search' => 'zed'])
        ->assertInertia(fn (Assert $page) => $page->where('bookings.total', 1));
});

/**
 * LIKE wildcards in departure booking search are treated as literal characters.
 */
test('departure booking search treats LIKE wildcards as literals', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    bookSeats($departure, 1);
    bookSeats($departure, 1);

    $literal = $departure->bookings()->orderBy('id')->first();
    $literal->update(['booking_reference' => 'BK-100%OFF']);

    departureBookings($departure, ['search' => '%'])
        ->assertInertia(fn (Assert $page) => $page
            ->where('bookings.total', 1)
            ->where('bookings.data.0.id', $literal->id));
});

/**
 * Assigned places can be changed within the sold/reserved and boat capacity limits and must be a number.
 */
test('departure seat limit can be adjusted within limits', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    bookSeats($departure, 4);

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 8])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('departures.show', $departure));

    expect($departure->fresh()->seat_limit)->toBe(8);

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 3])
        ->assertSessionHasErrors('seat_limit');

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 13])
        ->assertSessionHasErrors('seat_limit');

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 'abc'])
        ->assertSessionHasErrors('seat_limit');

    expect($departure->fresh()->seat_limit)->toBe(8);
});

/**
 * A closed departure keeps its assigned places.
 */
test('assigned places cannot be changed while a departure is closed', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page->where('departure.can_adjust', true));

    $this->actingAs($this->user)->post(route('departures.close', $departure), closePayload(false));

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page->where('departure.can_adjust', false));

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 8])
        ->assertSessionHasErrors([
            'seat_limit' => 'Assigned places can be changed only while this departure is open.',
        ]);

    expect($departure->fresh()->seat_limit)->toBe(10);
});

/**
 * Active holds count as reserved places when lowering the limit.
 */
test('departure seat limit respects active holds', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    holdSeats($departure, 6);

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 5])
        ->assertSessionHasErrors('seat_limit');

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 6])
        ->assertSessionHasNoErrors();
});

/**
 * Closing with the option on cancels bookings, releases seats and queues the deposit refund.
 */
test('closing a departure cancels and refunds its bookings', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    bookSeats($departure, 3);
    $booking = $departure->bookings()->sole();
    $payment = BoatPayment::factory()->create(['booking_id' => $booking->id, 'amount' => '20.00', 'status' => 'succeeded']);
    $tickets = app(BookingTicketService::class);
    $ticket = $tickets->issue($booking);
    $payload = $tickets->payload($ticket);
    $hold = BoatBookingHold::query()->create([
        'booking_id' => $booking->id,
        'departure_id' => $departure->id,
        'seat_count' => 3,
        'expires_at' => now()->addHour(),
        'status' => 'active',
    ]);

    $this->actingAs($this->user)->post(route('departures.close', $departure), closePayload(true))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('departures.show', $departure));

    expect($departure->fresh())->status->toBe('closed')->closed_at->not->toBeNull();
    expect($booking->fresh()->booking_status)->toBe('cancelled');
    expect($booking->cancellations()->sole()->reason)->toBe('Bad weather');
    expect($booking->items()->sole()->cancelled_quantity)->toBe(3);
    expect($payment->refunds()->sole())->amount->toBe('20.00')->status->toBe('pending');
    expect($ticket->fresh()->revoked_at)->not->toBeNull();
    expect($tickets->findValidByPayload($payload))->toBeNull();
    expect($hold->fresh()->status)->toBe('released');

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page
            ->where('departure.booked', 0)
            ->where('departure.status', 'closed')
            ->where('bookings.data.0.status', 'refund_pending')
            ->where('bookings.data.0.refund_amount', '20.00'));
});

/**
 * Closing with cancel and refund also cancels unresolved-payment bookings that still occupy seats.
 */
test('closing a departure cancels unresolved payment bookings', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    bookSeats($departure, 3, 'payment_unresolved');
    $booking = $departure->bookings()->sole();
    $tickets = app(BookingTicketService::class);
    $ticket = $tickets->issue($booking);

    $this->actingAs($this->user)->post(route('departures.close', $departure), closePayload(true))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('departures.show', $departure));

    expect($booking->fresh()->booking_status)->toBe('cancelled');
    expect($ticket->fresh()->revoked_at)->not->toBeNull();
});

/**
 * Closing needs a reason, keeps bookings when the option is off, and a closed departure cannot be closed again.
 */
test('closing a departure can keep its bookings and only open departures close', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    bookSeats($departure, 2);

    $this->actingAs($this->user)->post(route('departures.close', $departure), ['cancel_bookings' => false])
        ->assertSessionHasErrors('closure_reason');

    $this->actingAs($this->user)->post(route('departures.close', $departure), closePayload(false))
        ->assertSessionHasNoErrors();

    expect($departure->fresh())->status->toBe('closed')->closure_reason->toBe('Bad weather');
    expect($departure->bookings()->sole()->booking_status)->toBe('confirmed');

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page->where('departure.closure_reason', 'Bad weather'));

    $this->actingAs($this->user)->post(route('departures.close', $departure), closePayload(false))
        ->assertSessionHasErrors('cancel_bookings');
});

/**
 * A closed departure can be reopened and offers its seats again, but an open one cannot.
 */
test('a closed departure can be reopened', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');

    $this->actingAs($this->user)->post(route('departures.reopen', $departure))
        ->assertSessionHasErrors('departure');

    $this->actingAs($this->user)->post(route('departures.close', $departure), closePayload(false));

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page->where('departure.can_reopen', true)->where('departure.status', 'closed'));

    $this->actingAs($this->user)->post(route('departures.reopen', $departure))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('departures.show', $departure));

    expect($departure->fresh())->status->toBe('open')->closed_at->toBeNull()->closure_reason->toBeNull();

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page->where('departure.can_reopen', false)->where('departure.status', 'available'));
});

/**
 * Adjusting places, closing and reopening a departure are recorded with the acting user; a rejected change is not.
 */
test('departure actions are recorded in the activity log', function () {
    $departure = departureAt(BoatExperience::factory()->create(), '2027-01-05 09:00');
    $logged = fn () => Activity::query()->where('log_name', 'boat_departure')->where('event', 'updated')
        ->where('subject_id', $departure->id)->orderBy('id')->get();

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 99])
        ->assertSessionHasErrors('seat_limit');

    expect($logged())->toHaveCount(0);

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 8]);
    $this->actingAs($this->user)->post(route('departures.close', $departure), closePayload(false));
    $this->actingAs($this->user)->post(route('departures.reopen', $departure));

    $activities = $logged();

    expect($activities)->toHaveCount(3)
        ->and($activities->pluck('causer_id')->unique()->all())->toBe([$this->user->id])
        ->and($activities[0]->attribute_changes['attributes'])->toBe(['seat_limit' => 8])
        ->and($activities[1]->attribute_changes['attributes']['status'])->toBe('closed')
        ->and($activities[2]->attribute_changes['attributes']['status'])->toBe('open');
});

/**
 * Adjusting, closing and reopening stay available the day before the departure date, then none of them are allowed.
 */
test('departure actions stop once the departure date is reached', function () {
    $this->travelTo(Carbon::parse('2026-12-12 23:30:00', 'Europe/Rome'));

    $departure = departureAt(BoatExperience::factory()->create(), '2026-12-13 18:00');
    bookSeats($departure, 2);

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page
            ->where('departure.can_adjust', true)
            ->where('departure.can_cancel_bookings', true)
            ->where('departure.date_reached', false));

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 8])
        ->assertSessionHasNoErrors();

    $this->travelTo(Carbon::parse('2026-12-13 00:00:00', 'Europe/Rome'));

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page
            ->where('departure.can_adjust', false)
            ->where('departure.can_cancel_bookings', false)
            ->where('departure.date_reached', true));

    $this->actingAs($this->user)->patch(route('departures.seat-limit.update', $departure), ['seat_limit' => 9])
        ->assertSessionHasErrors([
            'seat_limit' => 'Assigned places cannot be changed once the departure date is reached.',
        ]);

    $this->actingAs($this->user)->post(route('departures.close', $departure), closePayload(true))
        ->assertSessionHasErrors([
            'cancel_bookings' => 'This departure cannot be closed once the departure date is reached.',
        ]);

    $this->actingAs($this->user)->post(route('departures.close', $departure), closePayload(false))
        ->assertSessionHasErrors([
            'cancel_bookings' => 'This departure cannot be closed once the departure date is reached.',
        ]);

    expect($departure->fresh())->status->toBe('open')->seat_limit->toBe(8);
    expect($departure->bookings()->sole()->booking_status)->toBe('confirmed');

    $departure->update(['status' => 'closed', 'closed_at' => now(), 'closure_reason' => 'Bad weather']);

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page
            ->where('departure.status', 'closed')
            ->where('departure.can_reopen', false)
            ->where('departure.date_reached', true));

    $this->actingAs($this->user)->post(route('departures.reopen', $departure))
        ->assertSessionHasErrors([
            'departure' => 'This departure cannot be reopened once the departure date is reached.',
        ]);

    expect($departure->fresh()->status)->toBe('closed');
});

/**
 * An active check-in blocks cancel and refund before the start; an undone check-in does not.
 */
test('bookings cannot be cancelled and refunded after a guest checks in', function () {
    $this->travelTo(Carbon::parse('2026-12-12 12:00:00', 'Europe/Rome'));

    $experience = BoatExperience::factory()->create();
    $departure = departureAt($experience, '2026-12-13 18:00');
    bookSeats($departure, 2);
    $booking = $departure->bookings()->sole();

    $checkIn = BoatBookingCheckIn::query()->create([
        'booking_id' => $booking->id,
        'departure_id' => $departure->id,
        'provider_id' => $experience->boat->provider_id,
        'scan_method' => 'manual',
        'guest_count' => 2,
        'seat_count' => 2,
        'checked_in_at' => now(),
        'undone_at' => now(),
        'undone_by' => $this->user->id,
        'undo_reason' => 'Mistake',
    ]);

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page->where('departure.can_cancel_bookings', true));

    $checkIn->update([
        'undone_at' => null,
        'undone_by' => null,
        'undo_reason' => null,
    ]);

    $this->actingAs($this->user)->get(route('departures.show', $departure))
        ->assertInertia(fn (Assert $page) => $page
            ->where('departure.can_cancel_bookings', false)
            ->where('departure.date_reached', false));

    $this->actingAs($this->user)->post(route('departures.close', $departure), closePayload(true))
        ->assertSessionHasErrors([
            'cancel_bookings' => 'Guests have checked in. Bookings can no longer be cancelled or refunded.',
        ]);

    expect($departure->fresh()->status)->toBe('open');
    expect($booking->fresh()->booking_status)->toBe('confirmed');
});
