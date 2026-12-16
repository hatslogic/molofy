<?php

namespace App\Modules\Experience\Database\Seeders;

use App\Modules\Experience\Models\BoatExperienceType;
use Illuminate\Database\Seeder;

class BoatExperienceTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            'sightseeing' => [
                'de' => 'Besichtigung',
                'en' => 'Sightseeing',
                'it' => 'Visita turistica',
            ],
            'sailing' => [
                'de' => 'Segeln',
                'en' => 'Sailing',
                'it' => 'Vela',
            ],
            'island' => [
                'de' => 'Inselausflug',
                'en' => 'Island Trip',
                'it' => 'Gita alle isole',
            ],
        ];

        foreach ($types as $code => $name) {
            BoatExperienceType::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'is_active' => true,
                ],
            );
        }
    }
}
