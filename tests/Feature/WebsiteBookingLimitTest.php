<?php

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Website\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    app()->setLocale('en');
});

test('booking posts are limited to 20 a minute', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    foreach (range(1, 20) as $attempt) {
        $this->post(route('booking.draft'), bookingDraftPayload($experience, [
            'adults' => 1,
            'children' => 0,
        ]))->assertRedirect(route('booking.visitor-information'));
    }

    $this->post(route('booking.draft'), bookingDraftPayload($experience, [
        'adults' => 1,
        'children' => 0,
    ]))->assertTooManyRequests();
});

test('one ip can hold at most three bookings', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience, seatLimit: 20);
    $payload = bookingDraftPayload($experience, ['adults' => 1, 'children' => 0]);

    foreach (range(1, 3) as $attempt) {
        $this->flushSession();
        $this->post(route('booking.draft'), $payload)
            ->assertRedirect(route('booking.visitor-information'));
    }

    $this->flushSession();
    $this->from(route('booking.create'))
        ->post(route('booking.draft'), $payload)
        ->assertRedirect(route('booking.create'))
        ->assertSessionHasErrors('date');

    expect(BoatBookingHold::query()->where('status', 'active')->count())->toBe(3);
});

test('a new hold replaces the old one in the same session', function () {
    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);
    $payload = bookingDraftPayload($experience, ['adults' => 1, 'children' => 0]);

    $draft = $this->post(route('booking.draft'), $payload)->assertRedirect();
    $session = (string) $draft->getCookie((string) config('session.cookie'))?->getValue();

    $this->withCookie((string) config('session.cookie'), $session)
        ->post(route('booking.start'), $payload)
        ->assertRedirect();
    $this->post(route('booking.draft'), $payload)->assertRedirect();

    expect(BoatBookingHold::query()->where('status', 'active')->count())->toBe(1)
        ->and(BoatBookingHold::query()->where('status', 'released')->count())->toBe(1);
});

test('visitor details need a valid captcha when it is on', function () {
    config([
        'services.turnstile.site_key' => 'site-key',
        'services.turnstile.secret' => 'secret-key',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
            ->push(['success' => false])
            ->push(['success' => true]),
    ]);

    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);
    $payload = [
        ...bookingDraftPayload($experience),
        ...bookingVisitorPayload(),
    ];

    $this->from(route('booking.visitor-information'))
        ->post(route('booking.visitor-information.store'), $payload)
        ->assertSessionHasErrors(['captcha' => 'Please complete the security check.']);

    $this->from(route('booking.visitor-information'))
        ->post(route('booking.visitor-information.store'), [...$payload, 'captcha' => 'bad-token'])
        ->assertSessionHasErrors('captcha');

    $this->post(route('booking.visitor-information.store'), [...$payload, 'captcha' => 'good-token'])
        ->assertRedirect(route('booking.summary'));

    expect(BoatBooking::query()->count())->toBe(1);
});

test('holding over half of a departure logs one warning', function () {
    Log::spy();

    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience, seatLimit: 10);

    $this->post(route('booking.draft'), bookingDraftPayload($experience, [
        'adults' => 6,
        'children' => 0,
    ]))->assertRedirect(route('booking.visitor-information'));

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(fn (string $message, array $context): bool => $message === 'More than half of a departure is held but not confirmed.'
            && $context['held_seats'] === 6
            && $context['seat_limit'] === 10);

    $this->post(route('booking.draft'), bookingDraftPayload($experience, [
        'adults' => 6,
        'children' => 0,
    ]))->assertRedirect();

    Log::shouldHaveReceived('warning')->once();
});

test('the visitor page gets the captcha key', function () {
    config([
        'services.turnstile.site_key' => 'site-key',
        'services.turnstile.secret' => 'secret-key',
    ]);

    $experience = bookingWebsiteExperience();
    bookingOpenDeparture($experience);

    $this->withSession([
        BookingController::DRAFT_SESSION_KEY => bookingDraftPayload($experience),
    ])->get(route('booking.visitor-information'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('captchaKey', 'site-key'));
});
