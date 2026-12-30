<?php

namespace App\Modules\Dashboard\Services;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Repositories\BookingRepository;
use App\Modules\Core\Support\Money;
use App\Modules\Dashboard\Http\Resources\DashboardBookingResource;
use App\Modules\Dashboard\Repositories\DashboardRepository;
use App\Modules\Provider\Models\Provider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use stdClass;

/**
 * Business logic for the down payment dashboard.
 *
 * @phpstan-import-type DashboardFilters from DashboardRepository
 *
 * @phpstan-type DashboardOverview array{bookings: int, total_value: float, deposits: float, refunds: float, refunded: int, outstanding: float, cancelled: int, currency: string}
 * @phpstan-type DashboardOperator array{id: int, name: string, bookings: int, deposits: float}
 */
class DashboardService
{
    /**
     * Create a new dashboard service instance.
     */
    public function __construct(
        private readonly DashboardRepository $dashboard,
        private readonly BookingRepository $bookings,
    ) {}

    /**
     * Get the filtered dashboard bookings as frontend-ready arrays.
     *
     * @param  DashboardFilters  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->dashboard
            ->paginate($filters)
            ->through(fn (BoatBooking $booking): array => DashboardBookingResource::make($booking)->toArray(request()));
    }

    /**
     * Get the overview totals and the per-operator breakdown for the period.
     *
     * @param  DashboardFilters  $filters
     * @return array{overview: DashboardOverview, operators: list<DashboardOperator>}
     */
    public function summary(array $filters): array
    {
        $totals = $this->dashboard->totalsByProvider($filters);

        $operators = $this->bookings->providerOptions()
            ->when($filters['provider'] !== '', fn (Collection $providers): Collection => $providers->where('id', (int) $filters['provider']))
            ->map(fn (Provider $provider): array => [
                'id' => $provider->id,
                'name' => $provider->company_name,
                'bookings' => (int) ($totals->get($provider->id)->bookings ?? 0),
                'deposits' => Money::fromDecimal($totals->get($provider->id)->deposits ?? 0)->toFloat(),
            ]);

        return [
            'overview' => [
                'bookings' => (int) $totals->sum('bookings'),
                'total_value' => $this->sum($totals, 'total_value'),
                'deposits' => $this->sum($totals, 'deposits'),
                'refunds' => $this->sum($totals, 'refunds'),
                'refunded' => (int) $totals->sum('refunded'),
                'outstanding' => $this->sum($totals, 'outstanding'),
                'cancelled' => (int) $totals->sum('cancelled'),
                'currency' => Money::code(),
            ],
            'operators' => array_values($operators->all()),
        ];
    }

    /**
     * Build the bookings query used by the CSV export.
     *
     * @param  DashboardFilters  $filters
     * @return Builder<BoatBooking>
     */
    public function exportQuery(array $filters): Builder
    {
        return $this->dashboard->exportQuery($filters);
    }

    /**
     * Get the provider options and the default period for the filters.
     *
     * @return array{providers: list<array{value: string, label: string}>, departure_from: string, departure_to: string}
     */
    public function filterOptions(): array
    {
        return [
            'providers' => array_values($this->bookings->providerOptions()
                ->map(fn (Provider $provider): array => ['value' => (string) $provider->id, 'label' => $provider->company_name])
                ->all()),
            'departure_from' => now()->startOfYear()->toDateString(),
            'departure_to' => now()->endOfYear()->toDateString(),
        ];
    }

    /**
     * Add up one money column across providers.
     *
     * @param  Collection<int, stdClass>  $totals
     */
    private function sum(Collection $totals, string $column): float
    {
        return $totals
            ->reduce(fn (Money $sum, stdClass $row): Money => $sum->add(Money::fromDecimal($row->{$column})), Money::zero())
            ->toFloat();
    }
}
