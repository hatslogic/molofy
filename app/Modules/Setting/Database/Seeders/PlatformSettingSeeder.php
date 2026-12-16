<?php

namespace App\Modules\Setting\Database\Seeders;

use App\Modules\Setting\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSettingSeeder extends Seeder
{
    /**
     * Seed default booking lock platform settings.
     */
    public function run(): void
    {
        $defaults = [
            PlatformSetting::BOOKING_CUTOFF_DAYS_BEFORE => 0,
            PlatformSetting::BOOKING_CUTOFF_TIME => '00:00',
            PlatformSetting::BOOKING_CUTOFF_TIMEZONE => 'Europe/Rome',
        ];

        PlatformSetting::withoutEvents(function () use ($defaults): void {
            foreach ($defaults as $key => $value) {
                PlatformSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => $value,
                        'updated_by' => null,
                        'updated_at' => now(),
                    ],
                );
            }
        });
    }
}
