<?php

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Services\SeatInventory;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceCategory;
use Illuminate\Support\Carbon;

/**
 * Create an open departure with a known seat limit.
 */
function seatInventoryDeparture(): BoatDeparture
{
    $experience = BoatExperience::factory()->create();
    $start = Carbon::parse('2027-06-18 10:00:00', 'Europe/Rome')->utc();

    return BoatDeparture::factory()->create([
        'experience_id' => $experience->id,
        'boat_id' => $experience->boat_id,
        'departure_at' => $start,
        'return_at' => $start->copy()->addHours(6),
        'status' => 'open',
        'seat_limit' => 10,
        'physical_capacity' => 12,
    ]);
}

test('ignores the current booking hold when counting remaining seats', function () {
    $departure = seatInventoryDeparture();
    $booking = BoatBooking::factory()->create([
        'departure_id' => $departure->id,
        'booking_status' => 'pending_payment',
    ]);

    BoatBookingHold::query()->create([
        'booking_id' => $booking->id,
        'departure_id' => $departure->id,
        'seat_count' => 3,
        'expires_at' => now()->addMinutes(10),
        'status' => 'active',
    ]);

    $inventory = app(SeatInventory::class);

    expect($inventory->remaining($departure))->toBe(7)
        ->and($inventory->remaining($departure, $booking->id))->toBe(10);
});

test('does not count booking items that do not consume a seat', function () {
    $departure = seatInventoryDeparture();
    $booking = BoatBooking::factory()->create([
        'departure_id' => $departure->id,
        'booking_status' => 'confirmed',
    ]);

    BoatBookingItem::factory()->create([
        'booking_id' => $booking->id,
        'experience_category_id' => BoatExperienceCategory::factory()->create([
            'experience_id' => $departure->experience_id,
        ])->id,
        'quantity' => 4,
        'consumes_seat_snapshot' => false,
        'line_total' => 400,
    ]);

    expect(app(SeatInventory::class)->remaining($departure))->toBe(10);
});
