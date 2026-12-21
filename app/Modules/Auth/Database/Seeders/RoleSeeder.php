<?php

namespace App\Modules\Auth\Database\Seeders;

use App\Modules\Auth\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    private const ROLES = [
        'platform_admin' => [
            'de' => 'Plattformadministrator',
            'en' => 'Platform Administrator',
            'it' => 'Amministratore della piattaforma',
        ],
        'boat_operator' => [
            'de' => 'Bootsbetreiber',
            'en' => 'Boat Operator',
            'it' => 'Operatore navale',
        ],
    ];

    public function run(): void
    {
        foreach (self::ROLES as $name => $label) {
            Role::query()->updateOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['label' => $label],
            );
        }
    }
}
