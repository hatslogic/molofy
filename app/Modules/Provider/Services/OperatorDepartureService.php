<?php

namespace App\Modules\Provider\Services;

use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Provider\Models\Provider;
use App\Modules\Provider\Repositories\OperatorDepartureRepository;
use Carbon\Carbon;

/**
 * Business logic for listing departures assigned to an operator portal provider.
 */
class OperatorDepartureService
{
    /**
     * Create a new operator departure service instance.
     */
    public function __construct(private readonly OperatorDepartureRepository $departures) {}

    /**
     * List departures for the provider on the given date (default today).
     *
     * @return list<array{
     *     id: int,
     *     experience_title: string,
     *     boat_name: string,
     *     departure_date: string,
     *     departure_time: string,
     *     return_time: string,
     *     status: string,
     *     bookings_count: int,
     *     checked_in_count: int
     * }>
     */
    public function list(Provider $provider, ?string $date = null): array
    {
        $timezone = (string) config('app.timezone');
        $day = filled($date)
            ? Carbon::createFromFormat('Y-m-d', (string) $date, $timezone)->startOfDay()
            : now($timezone)->startOfDay();

        $departures = $this->departures->listForProviderBetween(
            $provider,
            $day,
            $day->copy()->addDay(),
        );

        $departureIds = array_values(array_map(
            static fn (int|string $id): int => (int) $id,
            $departures->modelKeys(),
        ));

        $checkedInCounts = $this->departures->activeCheckInCounts($departureIds);

        return array_values(
            $departures
                ->map(fn (BoatDeparture $departure): array => [
                    'id' => $departure->id,
                    'experience_title' => (string) $departure->experience->title,
                    'boat_name' => (string) $departure->boat->name,
                    'departure_date' => $departure->departure_at->format('Y-m-d'),
                    'departure_time' => $departure->departure_at->format('H:i'),
                    'return_time' => $departure->return_at->format('H:i'),
                    'status' => (string) $departure->status,
                    'bookings_count' => (int) $departure->bookings_count,
                    'checked_in_count' => (int) ($checkedInCounts[$departure->id] ?? 0),
                ])
                ->all(),
        );
    }
}
