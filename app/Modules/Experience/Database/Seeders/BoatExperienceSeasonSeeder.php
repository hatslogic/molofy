<?php

namespace App\Modules\Experience\Database\Seeders;

use App\Modules\Experience\Models\BoatExperienceSeason;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BoatExperienceSeasonSeeder extends Seeder
{
    /**
     * Seed this year's seasons and hide last year.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $year = now()->year;
            $this->hideRanges();
            $seasons = $this->saveSeasons($year);
            $this->movePrices($seasons, $year);
            $this->hideLastYear($year);
        });
    }

    /**
     * Create or refresh this year's seasons.
     *
     * @return array<int, BoatExperienceSeason>
     */
    private function saveSeasons(int $year): array
    {
        $seasons = [];

        foreach ($this->seasons($year) as $key => $data) {
            $season = BoatExperienceSeason::query()
                ->whereDate('start_date', $data['start_date'])
                ->whereDate('end_date', $data['end_date'])
                ->orderByDesc('is_active')
                ->orderBy('id')
                ->first();

            if ($season instanceof BoatExperienceSeason) {
                $season->update($data);
                $seasons[$key] = $season;

                continue;
            }

            $seasons[$key] = BoatExperienceSeason::query()->create($data);
        }

        return $seasons;
    }

    /**
     * Move last year's season prices onto this year's matching season.
     *
     * @param  array<int, BoatExperienceSeason>  $seasons
     */
    private function movePrices(array $seasons, int $year): void
    {
        $lastYearSeasons = BoatExperienceSeason::query()
            ->whereYear('start_date', $year - 1)
            ->orderBy('id')
            ->get()
            ->filter(fn (BoatExperienceSeason $season): bool => $season->isMonth());

        foreach ($lastYearSeasons as $season) {
            $current = $seasons[$season->start_date->month];

            $season->prices()->update([
                'season_id' => $current->id,
                'start_date' => $current->start_date->toDateString(),
                'end_date' => $current->end_date->toDateString(),
            ]);
        }
    }

    /**
     * Hide active seasons that are not full calendar months.
     */
    private function hideRanges(): void
    {
        BoatExperienceSeason::query()
            ->active()
            ->get()
            ->reject(fn (BoatExperienceSeason $season): bool => $season->isMonth())
            ->each(fn (BoatExperienceSeason $season) => $season->update(['is_active' => false]));
    }

    /**
     * Hide every season whose dates fall in last year.
     */
    private function hideLastYear(int $year): void
    {
        BoatExperienceSeason::query()
            ->whereYear('start_date', $year - 1)
            ->whereYear('end_date', $year - 1)
            ->update(['is_active' => false]);
    }

    /**
     * Season names and dates for one year.
     *
     * @return array<int, array{name: array{de: string, en: string, it: string}, start_date: string, end_date: string, is_active: true}>
     */
    private function seasons(int $year): array
    {
        // February has 28 or 29 days
        $februaryEnd = Carbon::create($year, 2, 1)->endOfMonth()->toDateString();

        return [
            1 => [
                'name' => ['de' => 'Januar', 'en' => 'January', 'it' => 'Gennaio'],
                'start_date' => "$year-01-01",
                'end_date' => "$year-01-31",
                'is_active' => true,
            ],
            2 => [
                'name' => ['de' => 'Februar', 'en' => 'February', 'it' => 'Febbraio'],
                'start_date' => "$year-02-01",
                'end_date' => $februaryEnd,
                'is_active' => true,
            ],
            3 => [
                'name' => ['de' => 'März', 'en' => 'March', 'it' => 'Marzo'],
                'start_date' => "$year-03-01",
                'end_date' => "$year-03-31",
                'is_active' => true,
            ],
            4 => [
                'name' => ['de' => 'April', 'en' => 'April', 'it' => 'Aprile'],
                'start_date' => "$year-04-01",
                'end_date' => "$year-04-30",
                'is_active' => true,
            ],
            5 => [
                'name' => ['de' => 'Mai', 'en' => 'May', 'it' => 'Maggio'],
                'start_date' => "$year-05-01",
                'end_date' => "$year-05-31",
                'is_active' => true,
            ],
            6 => [
                'name' => ['de' => 'Juni', 'en' => 'June', 'it' => 'Giugno'],
                'start_date' => "$year-06-01",
                'end_date' => "$year-06-30",
                'is_active' => true,
            ],
            7 => [
                'name' => ['de' => 'Juli', 'en' => 'July', 'it' => 'Luglio'],
                'start_date' => "$year-07-01",
                'end_date' => "$year-07-31",
                'is_active' => true,
            ],
            8 => [
                'name' => ['de' => 'August', 'en' => 'August', 'it' => 'Agosto'],
                'start_date' => "$year-08-01",
                'end_date' => "$year-08-31",
                'is_active' => true,
            ],
            9 => [
                'name' => ['de' => 'September', 'en' => 'September', 'it' => 'Settembre'],
                'start_date' => "$year-09-01",
                'end_date' => "$year-09-30",
                'is_active' => true,
            ],
            10 => [
                'name' => ['de' => 'Oktober', 'en' => 'October', 'it' => 'Ottobre'],
                'start_date' => "$year-10-01",
                'end_date' => "$year-10-31",
                'is_active' => true,
            ],
            11 => [
                'name' => ['de' => 'November', 'en' => 'November', 'it' => 'Novembre'],
                'start_date' => "$year-11-01",
                'end_date' => "$year-11-30",
                'is_active' => true,
            ],
            12 => [
                'name' => ['de' => 'Dezember', 'en' => 'December', 'it' => 'Dicembre'],
                'start_date' => "$year-12-01",
                'end_date' => "$year-12-31",
                'is_active' => true,
            ],
        ];
    }
}
