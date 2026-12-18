<?php

namespace App\Modules\Booking\Database\Factories;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Experience\Models\BoatDeparture;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * @extends Factory<BoatBooking>
 */
class BoatBookingFactory extends Factory
{
    protected $model = BoatBooking::class;

    public function definition(): array
    {
        $secureToken = Str::random(40);

        return [
            'booking_reference' => 'BK-'.Str::upper(fake()->unique()->bothify('??######')),
            'departure_id' => BoatDeparture::factory(),
            'customer_user_id' => null,
            'referral_source' => null,
            'special_requests' => null,
            'allergies' => null,
            'locale' => 'de',
            'booking_status' => 'pending_payment',
            'total_amount' => '100.00',
            'deposit_rule_type' => 'percentage',
            'deposit_percentage' => '20.00',
            'deposit_fixed_amount' => null,
            'deposit_amount' => '20.00',
            'balance_amount' => '80.00',
            'currency' => 'EUR',
            'free_cancel_hours' => 24,
            'free_cancel_until' => now()->addMonth()->subDay(),
            'secure_token_hash' => hash('sha256', $secureToken),
            'secure_token_encrypted' => Crypt::encryptString($secureToken),
            'confirmed_at' => null,
            'cancelled_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this
            ->afterMaking(function (BoatBooking $booking): void {
                $this->fillCatalogSnapshots($booking);
            })
            ->afterCreating(function (BoatBooking $booking): void {
                if ($booking->contactDetail()->exists()) {
                    return;
                }

                $booking->contactDetail()->create([
                    'first_name' => fake()->firstName(),
                    'last_name' => fake()->lastName(),
                    'email' => fake()->safeEmail(),
                    'mobile_number' => fake()->e164PhoneNumber(),
                    'address_line_1' => fake()->streetAddress(),
                    'address_line_2' => null,
                    'city' => fake()->city(),
                    'postal_code' => fake()->postcode(),
                    'country_code' => fake()->countryCode(),
                ]);
            });
    }

    /**
     * Copy provider, boat and experience snapshots from the booking departure.
     */
    private function fillCatalogSnapshots(BoatBooking $booking): void
    {
        $departure = BoatDeparture::query()
            ->with(['boat.provider', 'experience'])
            ->find($booking->departure_id);

        if ($departure === null) {
            return;
        }

        $boat = $departure->boat;
        $provider = $boat === null ? null : $boat->provider;
        $experience = $departure->experience;

        $booking->forceFill([
            'provider_id' => $booking->provider_id
                ?? ($provider === null ? ($boat === null ? null : $boat->provider_id) : $provider->id),
            'boat_id' => $booking->boat_id ?? ($boat === null ? $departure->boat_id : $boat->id),
            'experience_id' => $booking->experience_id
                ?? ($experience === null ? $departure->experience_id : $experience->id),
            'provider_name' => $provider === null ? '' : (string) $provider->company_name,
            'boat_name' => $boat === null ? '' : (string) $boat->name,
            'experience_name' => $experience === null ? '' : (string) $experience->title,
        ]);
    }
}
