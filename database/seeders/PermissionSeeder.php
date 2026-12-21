<?php

namespace Database\Seeders;

use App\Modules\Auth\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    private const GUARD = 'web';

    /**
     * Role name => permissions granted to that role.
     *
     * @var array<string, list<string>>
     */
    private const ROLE_PERMISSIONS = [
        'platform_admin' => [
            'Users View',
            'Users Create',
            'Users Edit',
            'Providers View',
            'Providers Edit',
            'Boats Edit',
            'Bookings View',
            'Bookings Edit',
            'Bookings Cancel',
            'Departures View',
            'Departures Edit',
            'Settings View',
            'Settings Edit',
        ],
        'boat_operator' => [
            'Operator Portal Access',
        ],
    ];

    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (array_merge(...array_values(self::ROLE_PERMISSIONS)) as $name) {
            Permission::findOrCreate($name, self::GUARD);
        }

        // DatabaseSeeder uses WithoutModelEvents, so Spatie's model listener won't clear
        // the empty cache populated by findOrCreate() before syncPermissions() runs.
        $registrar->forgetCachedPermissions();

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            Role::query()
                ->where('name', $roleName)
                ->where('guard_name', self::GUARD)
                ->first()
                ?->syncPermissions($permissions);
        }

        $registrar->forgetCachedPermissions();
    }
}
