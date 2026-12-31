<?php

use App\Modules\Booking\Models\BoatBookingHold;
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
