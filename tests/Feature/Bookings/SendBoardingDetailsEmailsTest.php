<?php

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Notifications\BookingTemplateNotification;
use App\Modules\Booking\Services\BookingNotificationService;
use App\Modules\Core\Database\Seeders\EmailTemplateSeeder;
use App\Modules\Core\Models\EmailTemplate;
use App\Modules\Experience\Models\BoatDeparture;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2027-06-17 00:00:00', 'Europe/Rome'));
    app()->setLocale('en');
    $this->seed(EmailTemplateSeeder::class);
    Notification::fake();
});

/**
 * Create a booking departing the given number of minutes from now.
 *
 * @param  array<string, mixed>  $attributes
 * @param  array<string, mixed>  $departureAttributes
 */
function boardingBooking(int $minutes, array $attributes = [], array $departureAttributes = []): BoatBooking
{
    $departureAt = now()->addMinutes($minutes);

    $departure = BoatDeparture::factory()->create([
        'departure_at' => $departureAt,
        'return_at' => $departureAt->copy()->addHours(2),
        ...$departureAttributes,
    ]);

    return BoatBooking::factory()->for($departure, 'departure')->create([
        'booking_status' => 'confirmed',
        'locale' => 'it',
        ...$attributes,
    ])->refresh();
}

test('boarding details are sent once at midnight for departures on that day', function () {
    $this->travel(-1)->days();
    $booking = boardingBooking(24 * 60 + 9 * 60);
    $nextDay = boardingBooking(48 * 60);
    app(BookingNotificationService::class)->sendConfirmation($booking);

    $this->artisan('bookings:send-boarding-details')->assertSuccessful();
    Notification::assertSentOnDemandTimes(BookingTemplateNotification::class, 1);
    Notification::assertSentOnDemand(
        BookingTemplateNotification::class,
        fn (BookingTemplateNotification $notification): bool => $notification->subjectLine === "Conferma prenotazione {$booking->booking_reference}"
            && ! str_contains($notification->body, 'Molo demo 1'),
    );

    $this->travel(1)->days();
    $this->artisan('bookings:send-boarding-details')->assertSuccessful();
    $this->artisan('bookings:send-boarding-details')->assertSuccessful();

    Notification::assertSentOnDemandTimes(BookingTemplateNotification::class, 2);
    expect($nextDay->notifications()->count())->toBe(0);
    Notification::assertSentOnDemand(
        BookingTemplateNotification::class,
        fn (BookingTemplateNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === $booking->contactDetail->email
            && $notification->subjectLine === "Dettagli dell'imbarco per {$booking->booking_reference}"
            && str_contains($notification->body, 'Molo demo 1')
            && str_contains($notification->body, 'Barca demo')
            && str_contains($notification->body, '2027-06-17 09:00 (Europe/Rome)')
            && str_contains($notification->body, (string) $booking->departure->boat->skipper_name),
    );

    $this->assertDatabaseHas('boat_email_notifications', [
        'booking_id' => $booking->id,
        'template_id' => EmailTemplate::query()->where('template_code', BookingNotificationService::SECOND_CONFIRMATION)->where('locale', 'it')->value('id'),
        'deduplication_key' => "boarding-details:{$booking->id}:{$booking->departure_id}",
        'status' => 'queued',
    ]);
});

test('boarding details are sent only for active bookings with upcoming departures', function () {
    $late = boardingBooking(120);
    $partial = boardingBooking(180, ['booking_status' => 'partially_cancelled']);
    $closed = boardingBooking(240, [], ['status' => 'closed', 'closed_at' => now()]);

    boardingBooking(120, ['booking_status' => 'pending_payment']);
    boardingBooking(120, ['booking_status' => 'cancelled']);
    boardingBooking(120, ['booking_status' => 'expired']);
    boardingBooking(120, [], ['status' => 'cancelled']);
    boardingBooking(0);
    boardingBooking(-60);
    boardingBooking(25 * 60);

    $this->artisan('bookings:send-boarding-details')->assertSuccessful();

    Notification::assertSentOnDemandTimes(BookingTemplateNotification::class, 3);
    expect(BoatBooking::query()->whereHas('notifications')->orderBy('id')->pluck('id')->all())
        ->toBe([$late->id, $partial->id, $closed->id]);
});

test('moved bookings receive boarding details for their new departure', function () {
    $booking = boardingBooking(120);
    $this->artisan('bookings:send-boarding-details')->assertSuccessful();

    $target = BoatDeparture::factory()->create([
        'experience_id' => $booking->departure->experience_id,
        'boat_id' => $booking->departure->boat_id,
        'departure_at' => now()->addDays(3)->addHours(9),
        'return_at' => now()->addDays(3)->addHours(11),
    ]);
    $booking->update(['departure_id' => $target->id]);

    $this->artisan('bookings:send-boarding-details')->assertSuccessful();
    Notification::assertSentOnDemandTimes(BookingTemplateNotification::class, 1);

    $this->travel(3)->days();
    $this->artisan('bookings:send-boarding-details')->assertSuccessful();
    $this->artisan('bookings:send-boarding-details')->assertSuccessful();

    Notification::assertSentOnDemandTimes(BookingTemplateNotification::class, 2);

    expect(app(BookingNotificationService::class)->sendConfirmation($booking->refresh(), 'second'))->toBeTrue();
    Notification::assertSentOnDemandTimes(BookingTemplateNotification::class, 3);
    Notification::assertSentOnDemand(
        BookingTemplateNotification::class,
        fn (BookingTemplateNotification $notification): bool => $notification->subjectLine === "Dettagli dell'imbarco per {$booking->booking_reference}"
            && str_contains($notification->body, 'Molo demo 1'),
    );
});

test('boarding details are sent on a later run when the template becomes available', function () {
    $booking = boardingBooking(120);
    EmailTemplate::query()->where('template_code', BookingNotificationService::SECOND_CONFIRMATION)->update(['is_active' => false]);

    $this->artisan('bookings:send-boarding-details')->assertSuccessful();
    Notification::assertNothingSent();

    EmailTemplate::query()->where('template_code', BookingNotificationService::SECOND_CONFIRMATION)->update(['is_active' => true]);

    $this->artisan('bookings:send-boarding-details')->assertSuccessful();
    Notification::assertSentOnDemandTimes(BookingTemplateNotification::class, 1);
    expect($booking->notifications()->count())->toBe(1);
});

test('boarding details emails are scheduled daily at midnight in Rome', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_contains((string) $event->command, 'bookings:send-boarding-details'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 0 * * *')
        ->and($event->timezone)->toBe('Europe/Rome')
        ->and($event->withoutOverlapping)->toBeTrue();
});

test('queued boarding details are delivered only while the booking and recipient remain eligible', function (string $change) {
    $booking = boardingBooking(120);
    $originalEmail = $booking->contactDetail->email;
    $this->artisan('bookings:send-boarding-details')->assertSuccessful();

    $notification = Notification::sent(new AnonymousNotifiable, BookingTemplateNotification::class)->sole();

    match ($change) {
        'none' => null,
        'cancelled' => $booking->update(['booking_status' => 'cancelled']),
        'departure cancelled' => $booking->departure->update(['status' => 'cancelled']),
        'moved' => $booking->update(['departure_id' => BoatDeparture::factory()->create()->id]),
        'contact changed' => $booking->contactDetail->update(['email' => 'new@example.com']),
        'departed' => $this->travel(2)->hours(),
        'postponed' => $booking->departure->update([
            'departure_at' => now()->addDays(3),
            'return_at' => now()->addDays(3)->addHours(2),
        ]),
    };

    $messages = [];
    Event::listen(MessageSent::class, function (MessageSent $event) use (&$messages): void {
        $messages[] = $event->message;
    });

    (new ChannelManager(app()))->sendNow((new AnonymousNotifiable)->route('mail', $originalEmail), $notification);
    expect($messages)->toHaveCount($change === 'none' ? 1 : 0)
        ->and($booking->notifications()->sole()->status)->toBe($change === 'none' ? 'sent' : 'cancelled');

    if ($change === 'contact changed') {
        $this->artisan('bookings:send-boarding-details')->assertSuccessful();

        Notification::assertSentOnDemand(
            BookingTemplateNotification::class,
            fn (BookingTemplateNotification $notification, array $channels, object $notifiable): bool => ($notifiable->routes['mail'] ?? null) === 'new@example.com',
        );
        expect($booking->notifications()->count())->toBe(2);
    }
})->with(['none', 'cancelled', 'departure cancelled', 'moved', 'contact changed', 'departed', 'postponed']);

test('booking emails use the branded layout in the booking language', function () {
    $booking = boardingBooking(120, ['locale' => 'de']);
    app(BookingNotificationService::class)->sendConfirmation($booking, 'second');
    $notification = Notification::sent(new AnonymousNotifiable, BookingTemplateNotification::class)->sole();

    $messages = [];
    Event::listen(MessageSent::class, function (MessageSent $event) use (&$messages): void {
        $messages[] = $event->message;
    });

    (new ChannelManager(app()))->sendNow((new AnonymousNotifiable)->route('mail', 'guest@example.com'), $notification);
    $message = $messages[0];

    expect($notification->locale)->toBe('de')
        ->and($message->getHtmlBody())->toContain('class="panel"', asset('images/logo.png'), 'Treffpunkt', 'Datenschutzerklärung')
        ->and($message->getTextBody())->toContain('2027 MOLOFY. Alle Rechte vorbehalten.');
});
