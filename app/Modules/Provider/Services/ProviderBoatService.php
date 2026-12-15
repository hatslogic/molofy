<?php

namespace App\Modules\Provider\Services;

use App\Modules\Boat\Models\Boat;
use App\Modules\Provider\Repositories\ProviderBoatRepository;
use Illuminate\Support\Facades\DB;

/**
 * Business logic for editing a provider's boats and experience schedules.
 */
class ProviderBoatService
{
    /**
     * Create a new provider boat service instance.
     */
    public function __construct(private ProviderBoatRepository $boatsRepository) {}

    /**
     * Update the boat's online limit and its experience schedules in one transaction.
     *
     * @param  array<string, mixed>  $data  Validated payload: online_seat_limit and experiences (id, default_departure_time, default_return_time).
     */
    public function update(Boat $boat, array $data): Boat
    {
        return DB::transaction(function () use ($boat, $data): Boat {
            $this->boatsRepository->updateBoat($boat, ['online_seat_limit' => $data['online_seat_limit']]);

            foreach ($data['experiences'] as $experience) {
                $this->boatsRepository->updateExperience($boat, $experience['id'], [
                    'default_departure_time' => $experience['default_departure_time'],
                    'default_return_time' => $experience['default_return_time'],
                ]);
            }

            return $boat;
        });
    }
}
