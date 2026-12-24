<?php

namespace App\Modules\Provider\Repositories;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Provider\Models\Provider;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Data access for operator portal departure lists.
 */
class OperatorDepartureRepository
{
    /**
     * List departures for the provider between the given bounds.
     *
     * @return Collection<int, BoatDeparture>
     */
    public function listForProviderBetween(Provider $provider, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return BoatDeparture::query()
            ->with(['experience', 'boat'])
            ->withCount([
                'bookings as bookings_count' => fn ($query) => $query->whereIn(
                    'booking_status',
                    BookingStatus::confirmed(),
                ),
            ])
            ->whereHas('boat', fn ($query) => $query->where('provider_id', $provider->id))
            ->departingBetween($from, $to)
            ->orderBy('departure_at')
            ->get();
    }

    /**
     * Count active check-ins keyed by departure id.
     *
     * @param  list<int>  $departureIds
     * @return SupportCollection<int|string, int>
     */
    public function activeCheckInCounts(array $departureIds): SupportCollection
    {
        if ($departureIds === []) {
            return collect();
        }

        return BoatBookingCheckIn::query()
            ->whereNull('undone_at')
            ->whereIn('departure_id', $departureIds)
            ->selectRaw('departure_id, count(*) as aggregate')
            ->groupBy('departure_id')
            ->pluck('aggregate', 'departure_id');
    }
}
