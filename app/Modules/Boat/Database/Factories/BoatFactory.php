<?php

namespace App\Modules\Boat\Database\Factories;

use App\Modules\Boat\Models\Boat;
use App\Modules\Boat\Models\BoatType;
use App\Modules\Provider\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Boat>
 */
class BoatFactory extends Factory
{
    protected $model = Boat::class;

    public function definition(): array
    {
        return [
            'provider_id' => Provider::factory(),
            'name' => [
                'de' => 'Demo-Boot',
                'en' => 'Demo Boat',
                'it' => 'Barca demo',
            ],
            'boat_type_id' => BoatType::factory(),
            'max_capacity' => 12,
            'online_seat_limit' => 10,
            'length_meters' => '10.50',
            'width_meters' => '3.20',
            'cabin_count' => 1,
            'home_port' => [
                'de' => 'Demo-Hafen',
                'en' => 'Demo Port',
                'it' => 'Porto demo',
            ],
            'description' => [
                'de' => 'Demo-Boot für Rundfahrten.',
                'en' => 'Demo boat for sightseeing trips.',
                'it' => 'Barca demo per gite panoramiche.',
            ],
            'general_departure_area' => [
                'de' => 'Demo-Hafen',
                'en' => 'Demo Marina',
                'it' => 'Marina demo',
            ],
            'meeting_instructions' => [
                'de' => 'Treffen am Pier 1.',
                'en' => 'Meet at pier 1.',
                'it' => 'Incontro al molo 1.',
            ],
            'exact_meeting_point' => [
                'de' => 'Demo-Pier 1',
                'en' => 'Demo Pier 1',
                'it' => 'Molo demo 1',
            ],
            'skipper_name' => fake()->name(),
            'skipper_phone' => fake()->e164PhoneNumber(),
            'onboard_languages' => ['de', 'en', 'it'],
            'skipper_included' => true,
            'pets_allowed' => false,
            'timezone' => 'Europe/Rome',
            'is_active' => true,
        ];
    }
}
