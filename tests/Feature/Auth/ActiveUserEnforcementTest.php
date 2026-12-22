<?php

use App\Modules\Auth\Models\User;
use App\Modules\Boat\Models\Boat;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Services\DepartureAvailabilityService;
use App\Modules\Provider\Models\Provider;
use Illuminate\Support\Facades\Hash;

test('inactive user cannot log in with password', function () {
    $user = User::factory()->create([
        'email' => 'inactive@example.com',
        'password' => Hash::make('secret-password'),
        'is_active' => false,
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-password',
    ]);

    $this->assertGuest();
});

test('active session is logged out when user is deactivated', function () {
    $user = User::factory()->create([
        'is_active' => true,
    ]);

    $this->actingAs($user);

    $user->update(['is_active' => false]);

    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('payment unresolved booking reduces remaining seats in availability service', function () {
    $provider = Provider::factory()->create();
    $boat = Boat::factory()->create(['provider_id' => $provider->id, 'max_capacity' => 10]);
    $experience = BoatExperience::factory()->create(['boat_id' => $boat->id]);
    $departure = BoatDeparture::factory()->create([
        'boat_id' => $boat->id,
        'experience_id' => $experience->id,
        'seat_limit' => 6,
    ]);

    $booking = BoatBooking::factory()->create([
        'departure_id' => $departure->id,
        'provider_id' => $provider->id,
        'booking_status' => 'payment_unresolved',
    ]);

    BoatBookingItem::factory()->create([
        'booking_id' => $booking->id,
        'quantity' => 2,
        'cancelled_quantity' => 0,
        'consumes_seat_snapshot' => true,
    ]);

    $remaining = app(DepartureAvailabilityService::class)->remainingSeats([$departure->id]);

    expect($remaining[$departure->id])->toBe(4);
});
