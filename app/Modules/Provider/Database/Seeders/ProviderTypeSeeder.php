<?php

namespace App\Modules\Provider\Database\Seeders;

use App\Modules\Provider\Models\ProviderType;
use Illuminate\Database\Seeder;

class ProviderTypeSeeder extends Seeder
{
    public function run(): void
    {
        ProviderType::query()->updateOrCreate(
            ['code' => 'boat_operator'],
            [
                'name' => [
                    'de' => 'Bootsbetreiber',
                    'en' => 'Boat Operator',
                    'it' => 'Operatore nautico',
                ],
                'is_active' => true,
            ],
        );
    }
}
