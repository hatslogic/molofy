<?php

namespace App\Modules\Provider\Repositories;

use App\Modules\Boat\Models\Boat;
use App\Modules\Experience\Models\BoatExperience;

/**
 * Data access for updating a provider's boats and their experiences.
 */
class ProviderBoatRepository
{
    /**
     * Update the boat's online seat limit.
     *
     * @param  array{online_seat_limit: int}  $attributes
     */
    public function updateBoat(Boat $boat, array $attributes): Boat
    {
        $boat->update($attributes);

        return $boat;
    }

    /**
     * Update an experience that belongs to the given boat.
     *
     * @param  array{default_departure_time: string|null, default_return_time: string|null}  $attributes
     */
    public function updateExperience(Boat $boat, int $experienceId, array $attributes): BoatExperience
    {
        $experience = $boat->experiences()->whereKey($experienceId)->firstOrFail();
        $experience->update($attributes);

        return $experience;
    }
}
