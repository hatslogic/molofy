<?php

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\User;
use App\Modules\Boat\Database\Seeders\BoatTypeSeeder;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Experience\Database\Seeders\BoatExperienceTypeSeeder;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Services\DepartureAvailabilityService;
use App\Modules\Provider\Database\Seeders\ProviderTypeSeeder;
use Database\Seeders\DemoBookingSeeder;
use Database\Seeders\DemoProviderBoatSeeder;

/**
 * The demo bookings cover every calendar status, never oversell a departure and are not duplicated on a rerun.
 */
test('demo booking seeder adds bookings once and covers every departure status', function () {
    User::factory()->create(['is_platform_admin' => true]);

    $this->seed([
        ProviderTypeSeeder::class,
        BoatTypeSeeder::class,
        BoatExperienceTypeSeeder::class,
        RoleSeeder::class,
        DemoProviderBoatSeeder::class,
        DemoBookingSeeder::class,
    ]);

    $bookings = BoatBooking::query()->count();
    $this->seed(DemoBookingSeeder::class);

    expect($bookings)->toBeGreaterThan(0)
        ->and(BoatBooking::query()->count())->toBe($bookings);

    $service = app(DepartureAvailabilityService::class);
    $details = BoatDeparture::query()->get()->map(fn (BoatDeparture $departure): array => $service->detail($departure));

    expect($details->pluck('status')->unique()->sort()->values()->all())->toBe(['available', 'closed', 'limited', 'sold_out'])
        ->and($details->every(fn (array $detail): bool => $detail['seat_limit'] >= $detail['booked'] + $detail['held']))->toBeTrue();
});
