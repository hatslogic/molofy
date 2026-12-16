<?php

namespace App\Modules\Experience\Database\Factories;

use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Experience\Models\BoatExperienceSeason;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BoatExperienceSeason>
 */
class BoatExperienceSeasonFactory extends Factory
{
    protected $model = BoatExperienceSeason::class;

    public function definition(): array
    {
        return [
            'experience_id' => BoatExperience::factory(),
            'name' => [
                'de' => 'Hauptsaison',
                'en' => 'Main Season',
                'it' => 'Stagione principale',
            ],
            'start_date' => now()->startOfYear()->toDateString(),
            'end_date' => now()->endOfYear()->toDateString(),
            'is_active' => true,
        ];
    }
}
