<?php

namespace App\Modules\Auth\Database\Seeders;

use App\Modules\Auth\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::query()->updateOrCreate(
            [
                'name' => 'platform_admin',
                'guard_name' => 'web',
            ],
            [
                'label' => [
                    'de' => 'Plattformadministrator',
                    'en' => 'Platform Administrator',
                    'it' => 'Amministratore della piattaforma',
                ],
            ],
        );
    }
}
