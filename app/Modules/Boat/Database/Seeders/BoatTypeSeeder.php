<?php

namespace App\Modules\Boat\Database\Seeders;

use App\Modules\Boat\Models\BoatType;
use Illuminate\Database\Seeder;

class BoatTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            'motorboat' => [
                'de' => 'Motorboot',
                'en' => 'Motorboat',
                'it' => 'Motoscafo',
            ],
            'sailing' => [
                'de' => 'Segelboot',
                'en' => 'Sailing Boat',
                'it' => 'Barca a vela',
            ],
            'catamaran' => [
                'de' => 'Katamaran',
                'en' => 'Catamaran',
                'it' => 'Catamarano',
            ],
        ];

        foreach ($types as $code => $name) {
            BoatType::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'is_active' => true,
                ],
            );
        }
    }
}
