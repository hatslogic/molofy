<?php

namespace Database\Seeders;

use App\Modules\Auth\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private array $permissions = [
        'Users View',
        'Users Create',
        'Users Edit',
        'Providers View',
        'Providers Edit',
        'Boats Edit',
        'Bookings View',
        'Bookings Edit',
        'Bookings Cancel',
        'Settings View',
        'Settings Edit',
        'Departures View',
        'Departures Edit',
        'Bookings Cancel',
    ];

    /**
     * Seed permissions and assign them all to platform_admin.
     */
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->permissions as $permission) {
            Permission::query()->updateOrCreate(
                [
                    'name' => $permission,
                    'guard_name' => 'web',
                ],
            );
        }

        $role = Role::query()
            ->where('name', 'platform_admin')
            ->where('guard_name', 'web')
            ->first();

        if ($role === null) {
            return;
        }

        $role->syncPermissions(
            Permission::query()
                ->where('guard_name', 'web')
                ->pluck('name')
                ->all(),
        );
    }
}
