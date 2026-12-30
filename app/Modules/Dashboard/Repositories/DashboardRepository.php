<?php

namespace App\Modules\Dashboard\Repositories;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Repositories\BookingRepository;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use stdClass;

/**
 * Data access for the down payment dashboard.
 *
 * @phpstan-type DashboardFilters array{departure_from: string, departure_to: string, provider: string, search?: string, sort_by?: string, per_page?: int}
 */
class DashboardRepository
{
    /**
     * Sort options for the dashboard bookings table.
     *
     * @var list<string>
     */
    public const SORTABLE = [
        'standard',
        'fewest_bookings',
        'most_bookings',
        'most_cancellations',
    ];

    /**
     * Create a new dashboard repository instance.
     */
    public function __construct(private readonly BookingRepository $bookings) {}

    /**
     * Paginate the dashboard bookings with search and sorting.
     *
     * @param  DashboardFilters  $filters
     * @return LengthAwarePaginator<int, BoatBooking>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->listQuery($filters)
            ->paginate(max(5, min(50, (int) ($filters['per_page'] ?? 10))))
            ->withQueryString();
    }

    /**
     * Build the query of every booking in the period for exporting.
     *
     * @param  DashboardFilters  $filters
     * @return Builder<BoatBooking>
     */
    public function exportQuery(array $filters): Builder
    {
        return $this->listQuery($this->period($filters));
    }

    /**
     * Sum booking counts and amounts per provider for the period.
     *
     * @param  DashboardFilters  $filters
     * @return Collection<int, stdClass>
     */
    public function totalsByProvider(array $filters): Collection
    {
        $deposits = BoatPayment::query()
            ->toBase()
            ->selectRaw('booking_id, SUM(amount) AS amount')
            ->where('status', 'succeeded')
            ->where('payment_type', 'deposit')
            ->groupBy('booking_id');

        $refunds = BoatRefund::query()
            ->toBase()
            ->join('boat_payments', 'boat_payments.id', '=', 'boat_refunds.payment_id')
            ->selectRaw('boat_payments.booking_id, SUM(boat_refunds.amount) AS amount')
            ->whereIn('boat_refunds.status', BoatRefund::ACTIVE)
            ->groupBy('boat_payments.booking_id');

        return $this->providerQuery($filters)
            ->leftJoinSub($deposits, 'deposits', 'deposits.booking_id', '=', 'boat_bookings.id')
            ->leftJoinSub($refunds, 'refunds', 'refunds.booking_id', '=', 'boat_bookings.id')
            ->selectRaw('SUM(boat_bookings.total_amount) AS total_value')
            ->selectRaw('COALESCE(SUM(deposits.amount), 0) AS deposits')
            ->selectRaw('COALESCE(SUM(refunds.amount), 0) AS refunds')
            ->selectRaw('COUNT(refunds.booking_id) AS refunded')
            ->selectRaw("SUM(CASE WHEN boat_bookings.booking_status = 'cancelled' THEN 0 ELSE boat_bookings.balance_amount END) AS outstanding")
            ->selectRaw("SUM(CASE WHEN boat_bookings.booking_status = 'cancelled' AND refunds.booking_id IS NULL THEN 1 ELSE 0 END) AS cancelled")
            ->get()
            ->keyBy('provider_id');
    }

    /**
     * Build the filtered, sorted dashboard bookings query with eager loads.
     *
     * @param  DashboardFilters  $filters
     * @return Builder<BoatBooking>
     */
    private function listQuery(array $filters): Builder
    {
        $query = $this->query($filters)
            ->with([...BookingRepository::LIST_WITH, 'payments.refunds.cancellation']);

        $sortBy = $filters['sort_by'] ?? '';

        if (in_array($sortBy, ['fewest_bookings', 'most_bookings', 'most_cancellations'], true)) {
            $query
                ->select('boat_bookings.*')
                ->join('boat_departures as sort_departures', 'sort_departures.id', '=', 'boat_bookings.departure_id')
                ->join('boats as sort_boats', 'sort_boats.id', '=', 'sort_departures.boat_id')
                ->joinSub($this->providerQuery($filters), 'provider_counts', 'provider_counts.provider_id', '=', 'sort_boats.provider_id');

            match ($sortBy) {
                'fewest_bookings' => $query->orderBy('provider_counts.bookings'),
                'most_bookings' => $query->orderByDesc('provider_counts.bookings'),
                default => $query
                    ->orderByRaw("CASE WHEN boat_bookings.booking_status = 'cancelled' THEN 0 ELSE 1 END")
                    ->orderByDesc('provider_counts.cancellations'),
            };

            $query->orderBy('provider_counts.provider_id');
        }

        return $query
            ->orderBy(BoatDeparture::query()->select('departure_at')->whereColumn('boat_departures.id', 'boat_bookings.departure_id'))
            ->orderBy('boat_bookings.id');
    }

    /**
     * Count bookings and cancellations per provider for the period.
     *
     * @param  DashboardFilters  $filters
     */
    private function providerQuery(array $filters): QueryBuilder
    {
        return $this->query($this->period($filters))
            ->toBase()
            ->join('boat_departures', 'boat_departures.id', '=', 'boat_bookings.departure_id')
            ->join('boats', 'boats.id', '=', 'boat_departures.boat_id')
            ->selectRaw('boats.provider_id')
            ->selectRaw('COUNT(*) AS bookings')
            ->selectRaw("SUM(CASE WHEN boat_bookings.booking_status = 'cancelled' THEN 1 ELSE 0 END) AS cancellations")
            ->groupBy('boats.provider_id');
    }

    /**
     * Build the filtered query of reportable bookings.
     *
     * @param  DashboardFilters  $filters
     * @return Builder<BoatBooking>
     */
    private function query(array $filters): Builder
    {
        return $this->bookings->filteredQuery([
            'departure_from' => $filters['departure_from'],
            'departure_to' => $filters['departure_to'],
            'provider' => $filters['provider'],
            'search' => $filters['search'] ?? '',
            'booking_status' => implode(',', BookingStatus::reportable()),
        ]);
    }

    /**
     * Keep only the period and provider filters.
     *
     * @param  DashboardFilters  $filters
     * @return DashboardFilters
     */
    private function period(array $filters): array
    {
        return [
            'departure_from' => $filters['departure_from'],
            'departure_to' => $filters['departure_to'],
            'provider' => $filters['provider'],
        ];
    }
}
