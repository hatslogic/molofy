<?php

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Notifications\BookingTemplateNotification;
use App\Modules\Booking\Services\BookingNotificationService;
use App\Modules\Booking\Services\BookingOverviewPdf;
use App\Modules\Booking\Services\BookingTicketService;
use App\Modules\Core\Database\Seeders\EmailTemplateSeeder;
use App\Modules\Experience\Models\BoatDeparture;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as BladeView;
use Symfony\Component\Mime\Email;

beforeEach(function (): void {
    app()->setLocale('en');
    $this->seed(EmailTemplateSeeder::class);
    Notification::fake();
});

/**
 * Create a confirmed booking with a boarding ticket.
 */
function overviewBooking(): BoatBooking
{
    $departureAt = now()->addDay();
    $departure = BoatDeparture::factory()->create([
        'departure_at' => $departureAt,
        'return_at' => $departureAt->copy()->addHours(2),
    ]);

    $booking = BoatBooking::factory()->for($departure, 'departure')->create([
        'booking_status' => 'confirmed',
        'locale' => 'en',
        'special_requests' => 'Window seat <b>please</b>',
    ])->refresh();

    app(BookingTicketService::class)->issue($booking);

    return $booking->refresh();
}

/**
 * Deliver a queued booking notification and return the sent message.
 */
function deliverBookingEmail(BookingTemplateNotification $notification, string $email): ?Email
{
    $messages = [];
    Event::listen(MessageSent::class, function (MessageSent $event) use (&$messages): void {
        $messages[] = $event->message;
    });

    (new ChannelManager(app()))->sendNow((new AnonymousNotifiable)->route('mail', $email), $notification);

    return $messages[0] ?? null;
}

/**
 * Render the booking overview and return the HTML given to the PDF renderer.
 */
function overviewHtml(BoatBooking $booking): string
{
    $html = '';
    View::composer('pdf.booking-overview', function (BladeView $view) use (&$html): void {
        $html = view()->file($view->getPath(), $view->getData())->render();
    });

    app(BookingOverviewPdf::class)->render($booking->fresh(), 'en');

    return $html;
}

test('the first confirmation email attaches the booking overview pdf', function () {
    $booking = overviewBooking();
    app(BookingNotificationService::class)->sendConfirmation($booking);
    $notification = Notification::sent(new AnonymousNotifiable, BookingTemplateNotification::class)->sole();

    $message = deliverBookingEmail($notification, (string) $booking->contactDetail->email);
    $attachment = $message?->getAttachments()[0] ?? null;

    expect($message)->not->toBeNull()
        ->and($attachment?->getFilename())->toBe(app(BookingOverviewPdf::class)->filename($booking))
        ->and($attachment?->getMediaType())->toBe('application')
        ->and($attachment?->getMediaSubtype())->toBe('pdf')
        ->and($attachment?->getBody())->toStartWith('%PDF');
});

test('the booking overview pdf shows the confirmation page details', function () {
    $booking = overviewBooking();
    BoatBookingItem::factory()->for($booking, 'booking')->create();
    $token = Crypt::decryptString((string) $booking->secure_token_encrypted);

    $html = overviewHtml($booking);

    expect($html)->toContain($booking->booking_reference, 'Boarding Pass', 'Selected Boat', 'Booking Details', 'Contact Details', 'Price Overview', 'What Happens Next?')
        ->toContain('1 Adult', '1 × ', 'data:image/svg+xml;base64,', 'Window seat &lt;b&gt;please&lt;/b&gt;')
        ->not->toContain('<b>please</b>', '>Boat<', '>Experience<', 'Europe/Rome', $token, (string) $booking->ticket->qr_token_hash);
});

test('the booking overview pdf uses the booked departure time', function () {
    $booking = overviewBooking();
    $booking->departure->boat->update(['timezone' => 'Europe/Rome']);
    $booking->departure->update([
        'departure_at' => '2027-06-18 08:00:00',
        'return_at' => '2027-06-18 14:00:00',
    ]);

    $html = overviewHtml($booking);

    expect($html)->toContain('<strong>10:00</strong>', '>10:00 – 16:00 <');
});

test('the booking overview pdf only embeds safe public gallery images', function (string $path, bool $embedded) {
    $booking = overviewBooking();
    $booking->departure->experience->images()->create([
        'file_path' => $path,
        'alt_text' => ['en' => 'Boat'],
        'is_public' => true,
    ]);

    expect(str_contains(overviewHtml($booking), 'class="photo"'))->toBe($embedded);
})->with([
    'public image' => ['/images/website/boat-day-excursion.jpg', true],
    'image outside public folders' => ['/../vendor/phpoffice/wmf/tests/resources/chicken.png', false],
    'image outside storage' => ['../../../vendor/phpoffice/wmf/tests/resources/chicken.png', false],
    'unsupported image type' => ['/images/flags/hn.svg', false],
    'remote image' => ['https://example.com/images/website/boat-day-excursion.jpg', false],
]);

test('the booking overview pdf embeds gallery images from public storage', function () {
    $booking = overviewBooking();
    $path = 'overview-test-'.uniqid().'.jpg';
    Storage::disk('public')->put($path, (string) file_get_contents(public_path('images/website/boat-day-excursion.jpg')));
    $booking->departure->experience->images()->create([
        'file_path' => $path,
        'alt_text' => ['en' => 'Boat'],
        'is_public' => true,
    ]);

    try {
        expect(overviewHtml($booking))->toContain($path);
    } finally {
        Storage::disk('public')->delete($path);
    }
});

test('the boarding email attaches the booking overview pdf', function () {
    $booking = overviewBooking();
    app(BookingNotificationService::class)->sendConfirmation($booking, 'second');
    $notification = Notification::sent(new AnonymousNotifiable, BookingTemplateNotification::class)->sole();

    $message = deliverBookingEmail($notification, (string) $booking->contactDetail->email);
    $attachment = $message?->getAttachments()[0] ?? null;

    expect($message)->not->toBeNull()
        ->and($attachment?->getFilename())->toBe(app(BookingOverviewPdf::class)->filename($booking))
        ->and($attachment?->getBody())->toStartWith('%PDF');
});

test('the cancellation email does not attach the booking overview pdf', function () {
    $booking = overviewBooking();
    app(BookingNotificationService::class)->sendCancellation($booking);
    $notification = Notification::sent(new AnonymousNotifiable, BookingTemplateNotification::class)->sole();

    $message = deliverBookingEmail($notification, (string) $booking->contactDetail->email);

    expect($message)->not->toBeNull()
        ->and($message?->getAttachments())->toBe([]);
});

test('the overview email is not delivered after the guest email changes', function () {
    $booking = overviewBooking();
    $originalEmail = (string) $booking->contactDetail->email;
    app(BookingNotificationService::class)->sendConfirmation($booking);
    $notification = Notification::sent(new AnonymousNotifiable, BookingTemplateNotification::class)->sole();

    $booking->contactDetail->update(['email' => 'new@example.com']);

    expect(deliverBookingEmail($notification, $originalEmail))->toBeNull()
        ->and($booking->notifications()->sole()->status)->toBe('cancelled');
});
