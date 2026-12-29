<?php

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingTicket;
use App\Modules\Booking\Notifications\BookingTemplateNotification;
use App\Modules\Booking\Services\BookingTicketService;
use App\Modules\Booking\Services\SeatInventory;
use App\Modules\Core\Database\Seeders\EmailTemplateSeeder;
use App\Modules\Core\Models\LegalDocument;
use App\Modules\Experience\Database\Seeders\BoatExperienceSeasonSeeder;
use App\Modules\Experience\Models\BoatCategoryPrice;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Experience\Models\BoatExperienceSeason;
use App\Modules\Website\Http\Controllers\BookingController;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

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

beforeEach(function () {
    app()->setLocale('en');
});

test('visitor post validates required fields and keeps an active seat hold', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->from(route('booking.visitor-information', bookingDraftPayload($experience)))
        ->post(route('booking.visitor-information.store'), bookingDraftPayload($experience))
        ->assertSessionHasErrors(['firstName', 'lastName', 'email', 'phone', 'street', 'postalCity', 'country', 'referral']);

    $this->from(route('booking.visitor-information', bookingDraftPayload($experience)))
        ->post(route('booking.visitor-information.store'), [
            ...bookingDraftPayload($experience),
            ...bookingVisitorPayload(),
        ])
        ->assertRedirect(route('booking.summary'))
        ->assertSessionHas(BookingController::BOOKING_SESSION_KEY)
        ->assertSessionHas(BookingController::DRAFT_SESSION_KEY);

    $booking = BoatBooking::query()->with(['contactDetail', 'holds', 'items', 'consents'])->sole();
    $experience->loadMissing('boat.provider');

    expect($booking->booking_status)->toBe('pending_payment')
        ->and($booking->confirmed_at)->toBeNull()
        ->and($booking->provider_id)->toBe($experience->boat->provider_id)
        ->and($booking->boat_id)->toBe($experience->boat_id)
        ->and($booking->experience_id)->toBe($experience->id)
        ->and($booking->provider_name)->toBe((string) $experience->boat->provider->company_name)
        ->and($booking->boat_name)->toBe((string) $experience->boat->name)
        ->and($booking->experience_name)->toBe((string) $experience->title)
        ->and($booking->contactDetail?->email)->toBe('alex@example.com')
        ->and($booking->items)->toHaveCount(2)
        ->and($booking->holds)->toHaveCount(1)
        ->and($booking->holds->first()?->status)->toBe('active')
        ->and($booking->holds->first()?->seat_count)->toBe(3)
        ->and($booking->consents)->toHaveCount(1)
        ->and(BoatBookingHold::query()->count())->toBe(1);

    expect(app(SeatInventory::class)->remaining($booking->departure))->toBe(7);
});

test('visitor post normalizes whitespace and lowercases the email', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->from(route('booking.visitor-information', bookingDraftPayload($experience)))
        ->post(route('booking.visitor-information.store'), [
            ...bookingDraftPayload($experience),
            ...bookingVisitorPayload([
                'firstName' => '  Alex  ',
                'lastName' => "  O'Connor   Müller ",
                'email' => 'Alex@Example.COM',
                'phone' => ' +49  170  1234567 ',
                'street' => '  Example   Street 12 ',
                'postalCity' => '  80331   Munich ',
                'requests' => '  Window seat please  ',
            ]),
        ])
        ->assertRedirect(route('booking.summary'));

    $contact = BoatBooking::query()->with('contactDetail')->sole()->contactDetail;

    expect($contact?->first_name)->toBe('Alex')
        ->and($contact?->last_name)->toBe("O'Connor Müller")
        ->and($contact?->email)->toBe('alex@example.com')
        ->and($contact?->mobile_number)->toBe('+49 170 1234567')
        ->and($contact?->address_line_1)->toBe('Example Street 12')
        ->and($contact?->postal_code)->toBe('80331')
        ->and($contact?->city)->toBe('Munich')
        ->and(BoatBooking::query()->sole()->special_requests)->toBe('Window seat please');
});

test('visitor post rejects unsafe or malformed contact details', function (array $overrides, string $field, string $message) {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->from(route('booking.visitor-information', bookingDraftPayload($experience)))
        ->post(route('booking.visitor-information.store'), [
            ...bookingDraftPayload($experience),
            ...bookingVisitorPayload($overrides),
        ])
        ->assertSessionHasErrors([$field => $message]);

    expect(BoatBooking::query()->count())->toBe(0);
})->with([
    'markdown first name' => [['firstName' => '**Alex**'], 'firstName', 'Please enter a valid first name.'],
    'control character last name' => [['lastName' => "Example\x00Guest"], 'lastName', 'Please enter a valid last name.'],
    'invalid email' => [['email' => 'alex@'], 'email', 'Please enter a valid email address.'],
    'invalid phone' => [['phone' => 'call-me'], 'phone', 'Enter a valid phone number.'],
    'control character street' => [['street' => "Example Street\x0012"], 'street', 'Please enter a valid street and house number.'],
    'control character postcode' => [['postalCity' => "80331\x00Munich"], 'postalCity', 'Please enter a valid postcode and city.'],
    'control character requests' => [['requests' => "Window seat\x00please"], 'requests', 'Please enter valid special requests.'],
]);

test('summary redirects to visitor information when the pending booking session is missing', function () {
    $experience = bookingWebsiteExperience();

    $this->withSession([
        BookingController::DRAFT_SESSION_KEY => bookingDraftPayload($experience),
    ])->get(route('booking.summary'))
        ->assertRedirect(route('booking.visitor-information'));
});

test('booking steps show the time of the selected departure', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->withSession([
        BookingController::DRAFT_SESSION_KEY => [...bookingDraftPayload($experience), 'date' => null],
    ])->get(route('booking.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('availability.2027-06-18.time', '10:00 – 16:00')
            ->where('experience.time', fn (string $time): bool => str_starts_with($time, '09:00')));

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect(route('booking.summary'));

    foreach (['booking.create', 'booking.visitor-information', 'booking.summary'] as $step) {
        $this->get(route($step))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('experience.time', '10:00 – 16:00'));
    }
});

test('draft post reserves seats with an active hold and continues to visitor information', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->get(route('boats.show', $experience->slug))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('availability.2027-06-18.free', 10));

    $this->withSession([
        BookingController::DRAFT_SESSION_KEY => [
            'boat' => $experience->slug,
            'date' => null,
            'adults' => 1,
            'children' => 0,
        ],
    ])->from(route('booking.create'))
        ->post(route('booking.draft'), bookingDraftPayload($experience))
        ->assertRedirect(route('booking.visitor-information'))
        ->assertSessionHas(BookingController::DRAFT_SESSION_KEY, bookingDraftPayload($experience))
        ->assertSessionHas(BookingController::BOOKING_SESSION_KEY);

    $booking = BoatBooking::query()->with('holds')->sole();

    expect($booking->booking_status)->toBe('pending_payment')
        ->and($booking->holds)->toHaveCount(1)
        ->and($booking->holds->first()?->status)->toBe('active')
        ->and($booking->holds->first()?->seat_count)->toBe(3)
        ->and(app(SeatInventory::class)->remaining($booking->departure))->toBe(7);

    $this->get(route('booking.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('availability.2027-06-18.free', 7));

    $this->get(route('booking.visitor-information'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/VisitorInformation')
            ->where('boat', $experience->slug)
            ->where('date', '2027-06-18')
            ->where('adults', 2)
            ->where('children', 1));
});

test('confirm post confirms the pending booking', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect();

    $pending = BoatBooking::query()->with('holds')->sole();

    expect($pending->holds)->toHaveCount(1)
        ->and($pending->holds->first()?->status)->toBe('active');

    $response = $this->withSession([
        BookingController::BOOKING_SESSION_KEY => $pending->id,
    ])->post(route('booking.store'), bookingConfirmPayload($experience));

    $booking = $pending->fresh(['contactDetail', 'items', 'consents', 'holds', 'ticket']);

    $response->assertRedirect();
    $confirmationUrl = (string) $response->headers->get('Location');

    expect($confirmationUrl)->toContain('/booking/confirmation/')
        ->and($confirmationUrl)->not->toContain($booking->booking_reference);

    expect($booking->booking_status)->toBe('confirmed')
        ->and($booking->confirmed_at)->not->toBeNull()
        ->and((float) $booking->total_amount)->toBe(390.0)
        ->and((float) $booking->deposit_amount)->toBe(39.0)
        ->and((float) $booking->balance_amount)->toBe(351.0)
        ->and($booking->holds)->toHaveCount(1)
        ->and($booking->holds->first()?->status)->toBe('converted')
        ->and($booking->items)->toHaveCount(2)
        ->and($booking->consents)->toHaveCount(4)
        ->and($booking->consents->pluck('consent_type')->sort()->values()->all())->toBe(['newsletter', 'privacy', 'terms', 'withdrawal'])
        ->and($booking->ticket)->toBeInstanceOf(BoatBookingTicket::class)
        ->and($booking->ticket?->revoked_at)->toBeNull();

    $qrPayload = Crypt::decryptString((string) $booking->ticket?->qr_token_encrypted);

    expect($qrPayload)->not->toBe($booking->booking_reference)
        ->and(app(BookingTicketService::class)->findValidByPayload($qrPayload)?->id)->toBe($booking->ticket?->id)
        ->and(app(BookingTicketService::class)->findValidByPayload($booking->booking_reference))->toBeNull();

    $this->get($confirmationUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Confirmation')
            ->where('reference', $booking->booking_reference)
            ->where('booking.reference', $booking->booking_reference)
            ->where('booking.status', 'confirmed')
            ->where('booking.visitor.email', 'alex@example.com')
            ->where('booking.adults', 2)
            ->where('booking.children', 1)
            ->where('booking.total', 390)
            ->where('booking.deposit', 39)
            ->where('booking.balance', 351)
            ->where('booking.qrPayload', $qrPayload));
});

test('visitor post rejects overbooking when not enough seats remain', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience, seatLimit: 2);

    $this->withSession([
        BookingController::DRAFT_SESSION_KEY => bookingDraftPayload($experience, [
            'adults' => 2,
            'children' => 1,
        ]),
    ])->from(route('booking.visitor-information'))
        ->post(route('booking.visitor-information.store'), [
            ...bookingDraftPayload($experience, [
                'adults' => 2,
                'children' => 1,
            ]),
            ...bookingVisitorPayload(),
        ])
        ->assertRedirect(route('booking.visitor-information'))
        ->assertSessionHasErrors('adults');

    expect(BoatBooking::query()->count())->toBe(0)
        ->and(BoatBookingHold::query()->count())->toBe(0);
});

test('draft post rejects when another guest already holds the remaining seats', function () {
    $experience = bookingWebsiteExperience();
    $departure = bookingOpenDeparture($experience, seatLimit: 3);

    $this->post(route('booking.draft'), bookingDraftPayload($experience))
        ->assertRedirect(route('booking.visitor-information'));

    expect(app(SeatInventory::class)->remaining($departure))->toBe(0);

    $this->flushSession()
        ->from(route('booking.create'))
        ->post(route('booking.draft'), bookingDraftPayload($experience))
        ->assertRedirect(route('booking.create'))
        ->assertSessionHasErrors('date');

    expect(BoatBooking::query()->count())->toBe(1)
        ->and(BoatBookingHold::query()->where('status', 'active')->count())->toBe(1);
});

test('draft post rejects a fully booked departure', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience, seatLimit: 0);

    $this->from(route('booking.create'))
        ->post(route('booking.draft'), bookingDraftPayload($experience))
        ->assertRedirect(route('booking.create'))
        ->assertSessionHasErrors('date');

    expect(session()->get(BookingController::DRAFT_SESSION_KEY))->toBeNull();
});

test('draft post rejects a date without an open departure', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->from(route('booking.create'))
        ->post(route('booking.draft'), bookingDraftPayload($experience, [
            'date' => '2027-06-19',
        ]))
        ->assertRedirect(route('booking.create'))
        ->assertSessionHasErrors('date');
});

test('confirm post rejects when seats were taken before confirmation', function () {
    $experience = bookingWebsiteExperience();
    $departure = bookingOpenDeparture($experience, seatLimit: 3);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect();

    $pending = BoatBooking::query()->sole();

    $other = BoatBooking::factory()->create([
        'departure_id' => $departure->id,
        'booking_status' => 'confirmed',
        'confirmed_at' => now(),
    ]);
    $other->items()->delete();
    $other->items()->create([
        'experience_category_id' => $experience->categories->firstWhere('code', 'adult')->id,
        'category_name_snapshot' => ['en' => 'Adults'],
        'consumes_seat_snapshot' => true,
        'quantity' => 3,
        'unit_price' => 150,
        'line_total' => 450,
        'deposit_allocated' => 45,
    ]);

    $this->from(route('booking.summary'))
        ->withSession([
            BookingController::BOOKING_SESSION_KEY => $pending->id,
            BookingController::DRAFT_SESSION_KEY => bookingDraftPayload($experience),
        ])
        ->post(route('booking.store'), bookingConfirmPayload($experience))
        ->assertRedirect(route('booking.summary'))
        ->assertSessionHasErrors('date');

    expect($pending->fresh()->booking_status)->toBe('pending_payment');
});

test('confirm post rejects missing legal acceptances', function (array $overrides, string $field, string $message) {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect();

    $pending = BoatBooking::query()->sole();

    $this->from(route('booking.summary'))
        ->withSession([
            BookingController::BOOKING_SESSION_KEY => $pending->id,
        ])
        ->post(route('booking.store'), bookingConfirmPayload($experience, $overrides))
        ->assertSessionHasErrors([$field => $message]);

    expect($pending->fresh()->booking_status)->toBe('pending_payment')
        ->and($pending->consents()->whereIn('consent_type', ['terms', 'privacy', 'withdrawal'])->count())->toBe(0);
})->with([
    'terms' => [['accept_terms' => false], 'accept_terms', 'Please accept the Terms and Conditions and Privacy Policy.'],
    'withdrawal' => [['accept_withdrawal' => false], 'accept_withdrawal', 'Please acknowledge the withdrawal information.'],
]);

test('confirm post stores the active legal document version', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    LegalDocument::query()->create([
        'document_type' => 'terms',
        'locale' => 'en',
        'version' => '2026-12',
        'title' => 'Terms',
        'content' => 'Terms content',
        'published_at' => now(),
        'is_active' => true,
    ]);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect();

    $pending = BoatBooking::query()->sole();

    $this->withSession([
        BookingController::BOOKING_SESSION_KEY => $pending->id,
    ])->post(route('booking.store'), bookingConfirmPayload($experience))
        ->assertRedirect();

    $consents = $pending->fresh('consents')->consents->keyBy('consent_type');

    expect($consents->get('terms')?->document_version)->toBe('2026-12')
        ->and($consents->get('privacy')?->document_version)->toBe('website-v1')
        ->and($consents->get('withdrawal')?->document_version)->toBe('website-v1');
});

test('confirm post rejects missing pending booking session', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->from(route('booking.summary', bookingDraftPayload($experience)))
        ->post(route('booking.store'), bookingConfirmPayload($experience))
        ->assertSessionHasErrors('visitor');

    expect(BoatBooking::query()->count())->toBe(0);
});

test('confirmation page issues a boarding ticket when a confirmed booking has none', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect();

    $pending = BoatBooking::query()->sole();

    $this->withSession([
        BookingController::BOOKING_SESSION_KEY => $pending->id,
    ])->post(route('booking.store'), bookingConfirmPayload($experience))
        ->assertRedirect();

    $booking = $pending->fresh();
    $booking->ticket()->delete();

    $token = Crypt::decryptString((string) $booking->secure_token_encrypted);

    $this->get(route('booking.confirmation', ['token' => $token]))
        ->assertOk();

    $ticket = $booking->fresh(['ticket'])->ticket;
    $qrPayload = Crypt::decryptString((string) $ticket?->qr_token_encrypted);

    expect($ticket)->not->toBeNull()
        ->and($qrPayload)->not->toBe($booking->booking_reference);

    $this->get(route('booking.confirmation', ['token' => $token]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Confirmation')
            ->where('booking.qrPayload', $qrPayload)
            ->where('booking.experience.time', '10:00 – 16:00'));
});

test('confirmation page returns not found for an unknown booking token', function () {
    $this->get(route('booking.confirmation', ['token' => str_repeat('A', 40)]))
        ->assertNotFound();
});

test('confirmation page still opens after a partial cancellation', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect();

    $pending = BoatBooking::query()->sole();

    $this->withSession([
        BookingController::BOOKING_SESSION_KEY => $pending->id,
    ])->post(route('booking.store'), bookingConfirmPayload($experience))
        ->assertRedirect();

    $booking = $pending->fresh(['items.experienceCategory']);
    $adultItem = $booking->items->first(
        fn ($item): bool => $item->experienceCategory?->code === 'adult',
    );

    $adultItem?->update(['cancelled_quantity' => 1]);
    $booking->update([
        'booking_status' => 'partially_cancelled',
        'total_amount' => '240.00',
        'deposit_amount' => '24.00',
        'balance_amount' => '216.00',
    ]);

    $token = Crypt::decryptString((string) $booking->secure_token_encrypted);

    $this->get(route('booking.confirmation', ['token' => $token]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Confirmation')
            ->where('booking.status', 'partially_cancelled')
            ->where('booking.adults', 1)
            ->where('booking.children', 1)
            ->where('booking.total', 240)
            ->where('booking.visitor.email', 'alex@example.com'));
});

test('confirmation page returns not found for a cancelled booking token', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect();

    $pending = BoatBooking::query()->sole();

    $this->withSession([
        BookingController::BOOKING_SESSION_KEY => $pending->id,
    ])->post(route('booking.store'), bookingConfirmPayload($experience))
        ->assertRedirect();

    $booking = $pending->fresh();
    $booking->update(['booking_status' => 'cancelled', 'cancelled_at' => now()]);

    $token = Crypt::decryptString((string) $booking->secure_token_encrypted);

    $this->get(route('booking.confirmation', ['token' => $token]))
        ->assertNotFound();
});

test('confirmation page does not expose guest details from a booking reference', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect();

    $pending = BoatBooking::query()->sole();

    $this->withSession([
        BookingController::BOOKING_SESSION_KEY => $pending->id,
    ])->post(route('booking.store'), bookingConfirmPayload($experience))
        ->assertRedirect();

    $booking = $pending->fresh();

    $this->get(route('booking.confirmation', ['ref' => $booking->booking_reference]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Confirmation')
            ->where('booking', null)
            ->where('reference', null));
});

test('confirmation page is rate limited', function () {
    $token = str_repeat('B', 40);

    for ($attempt = 0; $attempt < 30; $attempt++) {
        $this->get(route('booking.confirmation', ['token' => $token]))
            ->assertNotFound();
    }

    $this->get(route('booking.confirmation', ['token' => $token]))
        ->assertTooManyRequests();
});

test('booking submissions are rate limited', function (string $route) {
    for ($attempt = 0; $attempt < 20; $attempt++) {
        $this->post(route($route))->assertRedirect();
    }

    $this->post(route($route))->assertTooManyRequests();
})->with(['booking.start', 'booking.draft', 'booking.visitor-information.store', 'booking.store']);

test('june month prices are snapshotted on a reserved booking while july keeps base prices', function () {
    $experience = bookingWebsiteExperience();
    $adult = $experience->categories->firstWhere('code', 'adult');
    $child = $experience->categories->firstWhere('code', 'child');
    $this->seed(BoatExperienceSeasonSeeder::class);
    $season = BoatExperienceSeason::month(6);
    assert($season instanceof BoatExperienceSeason);

    BoatCategoryPrice::query()->create([
        'experience_category_id' => $adult->id,
        'season_id' => $season->id,
        'period_type' => 'season',
        'start_date' => $season->start_date,
        'end_date' => $season->end_date,
        'price' => '180.00',
        'currency' => 'EUR',
    ]);
    BoatCategoryPrice::query()->create([
        'experience_category_id' => $child->id,
        'season_id' => $season->id,
        'period_type' => 'season',
        'start_date' => $season->start_date,
        'end_date' => $season->end_date,
        'price' => '110.00',
        'currency' => 'EUR',
    ]);

    bookingOpenDeparture($experience, '2027-06-18');

    $this->getJson(route('booking.quote', bookingDraftPayload($experience)))
        ->assertOk()
        ->assertJsonPath('adult.cents', 18000)
        ->assertJsonPath('child.cents', 11000)
        ->assertJsonPath('total.cents', 47000);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect(route('booking.summary'));

    $june = BoatBooking::query()->with('items')->sole();

    expect((float) $june->total_amount)->toBe(470.0)
        ->and($june->items->firstWhere('experience_category_id', $adult->id)?->unit_price)->toBe('180.00')
        ->and($june->items->firstWhere('experience_category_id', $child->id)?->unit_price)->toBe('110.00');

    $julyExperience = bookingWebsiteExperience(['slug' => 'booking-july-hop']);
    $julyAdult = $julyExperience->categories->firstWhere('code', 'adult');
    $julyChild = $julyExperience->categories->firstWhere('code', 'child');
    bookingOpenDeparture($julyExperience, '2027-07-06');

    $this->flushSession();

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($julyExperience, ['date' => '2027-07-06']),
        ...bookingVisitorPayload(['email' => 'july@example.com']),
    ])->assertRedirect(route('booking.summary'));

    $july = BoatBooking::query()->where('experience_id', $julyExperience->id)->with('items')->sole();

    expect((float) $july->total_amount)->toBe(390.0)
        ->and($july->items->firstWhere('experience_category_id', $julyAdult->id)?->unit_price)->toBe('150.00')
        ->and($july->items->firstWhere('experience_category_id', $julyChild->id)?->unit_price)->toBe('90.00');
});

test('quote returns cent-accurate prices without creating a booking or hold', function () {
    $experience = bookingWebsiteExperience();
    $experience->categories()->where('code', 'adult')->update(['base_price' => '49.50']);
    bookingOpenDeparture($experience);

    $this->getJson(route('booking.quote', [
        'boat' => $experience->slug,
        'adults' => 1,
        'children' => 0,
    ]))
        ->assertOk()
        ->assertJsonPath('adult.cents', 4950)
        ->assertJsonPath('adult.formatted', '€49.50')
        ->assertJsonPath('lines.0.unit.cents', 4950)
        ->assertJsonPath('lines.0.lineTotal.cents', 4950)
        ->assertJsonPath('total.cents', 4950)
        ->assertJsonPath('total.formatted', '€49.50');

    expect(BoatBooking::query()->count())->toBe(0)
        ->and(BoatBookingHold::query()->count())->toBe(0);
});

test('draft stores the same cent-accurate quote shown on the summary page', function () {
    $experience = bookingWebsiteExperience();
    $experience->categories()->where('code', 'adult')->update(['base_price' => '49.50']);
    bookingOpenDeparture($experience);

    $payload = bookingDraftPayload($experience, [
        'adults' => 1,
        'children' => 0,
    ]);

    $quote = $this->getJson(route('booking.quote', $payload))
        ->assertOk()
        ->json();

    $this->post(route('booking.draft'), $payload)
        ->assertRedirect(route('booking.visitor-information'));

    $booking = BoatBooking::query()->with('items')->sole();

    expect((float) $booking->total_amount)->toBe(49.5)
        ->and((int) round(((float) $booking->total_amount) * 100))->toBe($quote['total']['cents'])
        ->and((int) round(((float) $booking->deposit_amount) * 100))->toBe($quote['deposit']['cents']);

    $this->post(route('booking.visitor-information.store'), [
        ...$payload,
        ...bookingVisitorPayload(),
    ])->assertRedirect(route('booking.summary'));

    $this->get(route('booking.summary'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/booking/Summary')
            ->where('quote.total.cents', 4950)
            ->where('quote.total.formatted', '€49.50')
            ->where('quote.deposit.cents', $quote['deposit']['cents'])
            ->where('quote.balance.cents', $quote['balance']['cents']));
});

test('confirming a website booking sends one confirmation email to the guest', function () {
    $this->seed(EmailTemplateSeeder::class);
    Notification::fake();
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect(route('booking.summary'));
    Notification::assertNothingSent();

    $booking = BoatBooking::query()->sole();
    $response = $this->post(route('booking.store'), bookingConfirmPayload($experience));

    $response->assertRedirect();
    $this->get((string) $response->headers->get('Location'))->assertOk();
    $this->withSession([BookingController::BOOKING_SESSION_KEY => $booking->id])
        ->post(route('booking.store'), bookingConfirmPayload($experience));

    Notification::assertSentOnDemandTimes(BookingTemplateNotification::class, 1);
    Notification::assertSentOnDemand(
        BookingTemplateNotification::class,
        fn (BookingTemplateNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === 'alex@example.com'
            && $notification->subjectLine === "Booking Confirmation {$booking->booking_reference}",
    );
    $this->assertDatabaseHas('boat_email_notifications', [
        'booking_id' => $booking->id,
        'recipient_email' => 'alex@example.com',
        'status' => 'queued',
    ]);
});

test('failed booking confirmation does not send an email', function () {
    $this->seed(EmailTemplateSeeder::class);
    Notification::fake();
    $experience = bookingWebsiteExperience();
    $departure = bookingOpenDeparture($experience);

    $this->post(route('booking.visitor-information.store'), [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ])->assertRedirect(route('booking.summary'));
    $departure->update(['status' => 'closed', 'closed_at' => now()]);

    $this->from(route('booking.summary'))
        ->post(route('booking.store'), bookingConfirmPayload($experience))
        ->assertSessionHasErrors('date');

    Notification::assertNothingSent();
    $this->assertDatabaseCount('boat_email_notifications', 0);
});
