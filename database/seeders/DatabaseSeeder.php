<?php

namespace Database\Seeders;

use App\Modules\Auth\Database\Seeders\PlatformAdminSeeder;
use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Boat\Database\Seeders\BoatTypeSeeder;
use App\Modules\Core\Database\Seeders\EmailTemplateSeeder;
use App\Modules\Experience\Database\Seeders\BoatExperienceSeasonSeeder;
use App\Modules\Experience\Database\Seeders\BoatExperienceTypeSeeder;
use App\Modules\Provider\Database\Seeders\ProviderTypeSeeder;
use App\Modules\Setting\Database\Seeders\BoatCancellationSettingSeeder;
use App\Modules\Setting\Database\Seeders\PlatformSettingSeeder;
use App\Modules\Website\Database\Seeders\WebsiteGalleryMediaSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ProviderTypeSeeder::class,
            BoatTypeSeeder::class,
            BoatExperienceTypeSeeder::class,
            BoatExperienceSeasonSeeder::class,
            RoleSeeder::class,
            PermissionSeeder::class,
            PlatformAdminSeeder::class,
            BoatCancellationSettingSeeder::class,
            PlatformSettingSeeder::class,
            EmailTemplateSeeder::class,
            WebsiteGalleryMediaSeeder::class,
        ]);

        if (app()->isLocal()) {
            $this->call([
                DemoProviderBoatSeeder::class,
                DemoBookingSeeder::class,
            ]);
        }
    }
}
