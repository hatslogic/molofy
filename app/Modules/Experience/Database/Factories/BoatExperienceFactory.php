<?php

namespace App\Modules\Experience\Database\Factories;

use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BoatExperience>
 */
class BoatExperienceFactory extends Factory
{
    protected $model = BoatExperience::class;

    public function definition(): array
    {
        $code = Str::upper(fake()->unique()->bothify('EXP-??####'));

        return [
            'boat_id' => Boat::factory(),
            'internal_code' => $code,
            'slug' => Str::lower($code),
            'title' => [
                'de' => 'Demo-Ausflug',
                'en' => 'Demo Trip',
                'it' => 'Gita demo',
            ],
            'short_description' => [
                'de' => 'Ein dreistündiger Bootsausflug.',
                'en' => 'A three-hour boat trip.',
                'it' => 'Una gita in barca di tre ore.',
            ],
            'description' => [
                'de' => 'Ausflug mit Abfahrt und Rückkehr am selben Steg.',
                'en' => 'A trip that departs and returns to the same pier.',
                'it' => 'Una gita con partenza e ritorno allo stesso molo.',
            ],
            'booking_type' => 'seat_based',
            'experience_type_id' => BoatExperienceType::factory(),
            'duration_minutes' => 180,
            'default_departure_time' => '09:00:00',
            'default_return_time' => '12:00:00',
            'min_tickets' => 1,
            'max_tickets' => 10,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
