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
        $timezone = (string) ($provider->boats()->value('timezone') ?: config('app.timezone'));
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
                ->map(function (BoatDeparture $departure) use ($checkedInCounts): array {
                    $localTimezone = (string) ($departure->boat->timezone ?: config('app.timezone'));
                    $localStart = $departure->departure_at->copy()->setTimezone($localTimezone);
                    $localReturn = $departure->return_at->copy()->setTimezone($localTimezone);

                    return [
                        'id' => $departure->id,
                        'experience_title' => (string) $departure->experience->title,
                        'boat_name' => (string) $departure->boat->name,
                        'departure_date' => $localStart->format('Y-m-d'),
                        'departure_time' => $localStart->format('H:i'),
                        'return_time' => $localReturn->format('H:i'),
                        'status' => (string) $departure->status,
                        'bookings_count' => (int) $departure->bookings_count,
                        'checked_in_count' => (int) ($checkedInCounts[$departure->id] ?? 0),
                    ];
                })
                ->all(),
        );
    }
}
