<?php

namespace App\Console\Commands;

use App\Modules\Experience\Database\Seeders\BoatExperienceSeasonSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('experience:seed-monthly-seasons')]
#[Description('Seed the January to December seasons for the current year')]
class SeedMonthSeasonsCommand extends Command
{
    /**
     * Seed the current-year month catalog.
     */
    public function handle(): int
    {
        $this->call('db:seed', [
            '--class' => BoatExperienceSeasonSeeder::class,
            '--force' => true,
        ]);

        return self::SUCCESS;
    }
}
