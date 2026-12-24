<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Services\BookingTicketService;
use App\Modules\Core\Database\Seeders\EmailTemplateSeeder;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperienceCategory;
use App\Modules\Payments\Models\BoatPayment;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    app()->setLocale('en');
});

/**
 * Create a confirmed booking with two guests and a paid deposit.
 */
function makeTicketBooking(): BoatBooking
{
    $departure = BoatDeparture::factory()->create();

    $booking = BoatBooking::factory()->for($departure, 'departure')->create([
        'booking_status' => 'confirmed',
        'confirmed_at' => now(),
        'free_cancel_until' => now()->addDays(5),
    ]);

    BoatBookingItem::factory()->for($booking, 'booking')->create([
        'experience_category_id' => BoatExperienceCategory::factory()->create(['experience_id' => $departure->experience_id])->id,
        'quantity' => 2,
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

test('issued boarding payloads validate and booking references do not', function () {
    $booking = BoatBooking::factory()->create([
        'booking_status' => 'confirmed',
        'confirmed_at' => now(),
    ]);
    $tickets = app(BookingTicketService::class);

    $ticket = $tickets->issue($booking);
    $payload = $tickets->payload($ticket);

    expect($payload)->not->toBe($booking->booking_reference)
        ->and($tickets->findValidByPayload($payload)?->id)->toBe($ticket->id)
        ->and($tickets->findValidByPayload($booking->booking_reference))->toBeNull()
        ->and($tickets->findValidByPayload($payload.'x'))->toBeNull();
});

test('full cancellation revokes the boarding ticket', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(PermissionSeeder::class);
    $this->seed(EmailTemplateSeeder::class);
    Notification::fake();

    $booking = makeTicketBooking();
    $tickets = app(BookingTicketService::class);
    $ticket = $tickets->issue($booking);
    $payload = $tickets->payload($ticket);

    $admin = User::factory()->create(['is_platform_admin' => true, 'email_verified_at' => now()]);
    $admin->syncRoles(['platform_admin']);

    $this->actingAs($admin)
        ->post(route('bookings.cancel', $booking), ['cancellation_source' => 'guest', 'reason' => 'Guest is ill'])
        ->assertRedirect(route('bookings.show', $booking));

    expect($ticket->fresh()->revoked_at)->not->toBeNull()
        ->and($tickets->findValidByPayload($payload))->toBeNull();
});
