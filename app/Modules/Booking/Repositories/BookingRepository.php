<?php

namespace App\Modules\Booking\Repositories;

use App\Modules\Boat\Models\Boat;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingContactDetail;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Core\Repositories\CommonFilterRepository;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Provider\Models\Provider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use stdClass;

/**
 * Data access for admin bookings, their stats and move targets.
 *
 * @phpstan-type BookingFilters array{search?: string, experience?: string, departure_from?: string, departure_to?: string, provider?: string, booking_status?: string, payment_status?: string, entry_status?: string, unresolved_payment?: string, sort_by?: string, sort_order?: string, per_page?: int}
 */
class BookingRepository
{
    /**
     * Columns allowed for sorting on the bookings index.
     *
     * @var list<string>
     */
    private const SORTABLE = [
        'booking_reference',
        'departure_at',
        'guest_name',
        'total_amount',
        'booking_status',
        'created_at',
    ];

    /**
     * Relations for list rows and CSV export.
     *
     * @var list<string>
     */
    private const LIST_WITH = [
        'contactDetail',
        'departure.experience',
        'departure.boat.provider',
        'items',
        'payments.refunds',
        'checkIns',
    ];

    /**
     * Relations for the booking details page.
     *
     * @var list<string>
     */
    private const DETAIL_WITH = [
        'contactDetail',
        'departure.experience',
        'departure.boat.boatType',
        'departure.boat.provider',
        'items',
        'payments.refunds',
        'checkIns.checkedInBy',
        'checkIns.undoneBy',
        'notes.user',
        'moves.oldDeparture',
        'moves.newDeparture',
        'moves.movedBy',
        'notifications.template',
        'cancellations.cancelledBy',
        'ticket',
    ];

    /**
     * Create a new booking repository instance.
     */
    public function __construct(private readonly CommonFilterRepository $commonFilter) {}

    /**
     * Paginate bookings with filters, search and sorting.
     *
     * @param  BookingFilters  $filters
     * @return LengthAwarePaginator<int, BoatBooking>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->orderedQuery($filters)
            ->paginate(max(5, min(50, (int) ($filters['per_page'] ?? 10))))
            ->withQueryString();
    }

    /**
     * Build the filtered, sorted bookings query for exporting.
     *
     * @param  BookingFilters  $filters
     * @return Builder<BoatBooking>
     */
    public function exportQuery(array $filters): Builder
    {
        return $this->orderedQuery($filters);
    }

    /**
     * Count all bookings for the stat cards; list filters do not affect these totals.
     *
     * @param  BookingFilters  $filters
     * @return array{total: int, confirmed: int, cancelled: int, checked_in: int, unresolved: int}
     */
    public function stats(array $filters): array
    {
        $query = $this->filteredQuery([]);

        /** @var stdClass $counts */
        $counts = (clone $query)
            ->toBase()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN booking_status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed")
            ->selectRaw("SUM(CASE WHEN booking_status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled")
            ->first();

        return [
            'total' => (int) $counts->total,
            'confirmed' => (int) $counts->confirmed,
            'cancelled' => (int) $counts->cancelled,
            'checked_in' => $this->applyEntryStatus(clone $query, 'checked_in')->count(),
            'unresolved' => $this->applyUnresolvedPayment(clone $query)->count(),
        ];
    }

    /**
     * Load everything the booking details page shows.
     */
    public function loadDetail(BoatBooking $booking): BoatBooking
    {
        return $booking->load(self::DETAIL_WITH);
    }

    /**
     * List experiences for the filter select.
     *
     * @return Collection<int, BoatExperience>
     */
    public function experienceOptions(): Collection
    {
        return BoatExperience::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'title']);
    }

    /**
     * List providers for the filter select.
     *
     * @return Collection<int, Provider>
     */
    public function providerOptions(): Collection
    {
        return Provider::query()->orderBy('company_name')->get(['id', 'company_name']);
    }

    /**
     * List open future departures of the booking's experience with their free seats.
     *
     * @return array<int, array{departure: BoatDeparture, free_seats: int}>
     */
    public function moveCandidates(BoatBooking $booking): array
    {
        return BoatDeparture::query()
            ->where('experience_id', $booking->departure->experience_id)
            ->where('status', 'open')
            ->where('departure_at', '>', now())
            ->whereKeyNot($booking->departure_id)
            ->orderBy('departure_at')
            ->limit(50)
            ->get()
            ->map(fn (BoatDeparture $departure): array => [
                'departure' => $departure,
                'free_seats' => $this->freeSeats($departure),
            ])
            ->all();
    }

    /**
     * Count the seats still free on a departure.
     */
    public function freeSeats(BoatDeparture $departure): int
    {
        $booked = (int) BoatBookingItem::query()
            ->where('consumes_seat_snapshot', true)
            ->whereHas(
                'booking',
                fn (Builder $booking): Builder => $booking
                    ->where('departure_id', $departure->id)
                    ->whereIn('booking_status', config('booking.groups.seat_taking')),
            )
            ->selectRaw('COALESCE(SUM(quantity - cancelled_quantity), 0) AS seats')
            ->value('seats');

        $held = (int) BoatBookingHold::query()
            ->where('departure_id', $departure->id)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->sum('seat_count');

        return max(0, $departure->seat_limit - $booked - $held);
    }

    /**
     * Build the filtered bookings query with eager loads and sort order.
     *
     * @param  BookingFilters  $filters
     * @return Builder<BoatBooking>
     */
    private function orderedQuery(array $filters): Builder
    {
        $query = $this->filteredQuery($filters)->with(self::LIST_WITH);
        $direction = ($filters['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $sortBy = in_array($filters['sort_by'] ?? '', self::SORTABLE, true)
            ? $filters['sort_by']
            : 'created_at';

        match ($sortBy) {
            'departure_at' => $query->orderBy(
                BoatDeparture::query()->select('departure_at')->whereColumn('boat_departures.id', 'boat_bookings.departure_id'),
                $direction,
            ),
            'guest_name' => $query
                ->orderBy($this->contactColumn('last_name'), $direction)
                ->orderBy($this->contactColumn('first_name'), $direction),
            default => $query->orderBy($sortBy, $direction),
        };

        return $query->orderBy('id', $direction);
    }

    /**
     * Build the filtered bookings query shared by the list, stats and export.
     *
     * @param  BookingFilters  $filters
     * @return Builder<BoatBooking>
     */
    private function filteredQuery(array $filters): Builder
    {
        $search = $filters['search'] ?? '';
        $bookingStatuses = $this->splitFilterValues($filters['booking_status'] ?? '');
        $paymentStatuses = $this->splitFilterValues($filters['payment_status'] ?? '');
        $entryStatuses = $this->splitFilterValues($filters['entry_status'] ?? '');
        $unresolvedPayment = $filters['unresolved_payment'] ?? '';
        $hasDepartureFilter = ($filters['experience'] ?? '') !== ''
            || ($filters['provider'] ?? '') !== ''
            || ($filters['departure_from'] ?? '') !== ''
            || ($filters['departure_to'] ?? '') !== '';

        return BoatBooking::query()
            ->when($search !== '', fn (Builder $query): Builder => $this->applySearch($query, $search))
            ->when($hasDepartureFilter, fn (Builder $query): Builder => $this->applyDepartureFilters($query, $filters))
            ->when($bookingStatuses !== [], fn (Builder $query): Builder => $query->whereIn('booking_status', $bookingStatuses))
            ->when($paymentStatuses !== [], fn (Builder $query): Builder => $query->whereIn('payment_status', $paymentStatuses))
            ->when($entryStatuses !== [], fn (Builder $query): Builder => $this->applyEntryStatuses($query, $entryStatuses))
            ->when($unresolvedPayment !== '', fn (Builder $query): Builder => $this->applyUnresolvedPayment($query));
    }

    /**
     * Search booking reference, guest contact fields and experience title.
     *
     * @param  Builder<BoatBooking>  $query
     * @return Builder<BoatBooking>
     */
    private function applySearch(Builder $query, string $search): Builder
    {
        return $query->where(function (Builder $query) use ($search): void {
            $this->commonFilter->searchToMultipleFields($query, ['booking_reference'], $search);

            $query->orWhereHas('contactDetail', function (Builder $contact) use ($search): void {
                $this->commonFilter->searchToMultipleFields(
                    $contact,
                    ['first_name', 'last_name', 'email', "first_name || ' ' || last_name"],
                    $search,
                );
            });

            $query->orWhereHas('departure.experience', function (Builder $experience) use ($search): void {
                $this->commonFilter->searchToMultipleFields($experience, ['title'], $search);
            });
        });
    }

    /**
     * Limit bookings by experience, provider and/or departure date range in one subquery.
     *
     * @param  Builder<BoatBooking>  $query
     * @param  BookingFilters  $filters
     * @return Builder<BoatBooking>
     */
    private function applyDepartureFilters(Builder $query, array $filters): Builder
    {
        $experiences = $this->splitFilterValues($filters['experience'] ?? '');
        $providers = $this->splitFilterValues($filters['provider'] ?? '');
        $from = $filters['departure_from'] ?? '';
        $to = $filters['departure_to'] ?? '';

        return $query->whereIn(
            'departure_id',
            BoatDeparture::query()
                ->select('id')
                ->when($experiences !== [], fn (Builder $q): Builder => $q->whereIn('experience_id', $experiences))
                ->when(
                    $providers !== [],
                    fn (Builder $q): Builder => $q->whereIn(
                        'boat_id',
                        Boat::query()->select('id')->whereIn('provider_id', $providers),
                    ),
                )
                ->when($from !== '', fn (Builder $q): Builder => $q->where('departure_at', '>=', $from))
                ->when(
                    $to !== '',
                    fn (Builder $q): Builder => $q->where(
                        'departure_at',
                        '<',
                        Carbon::parse($to)->addDay()->toDateString(),
                    ),
                ),
        );
    }

    /**
     * Limit open bookings to those with an unresolved payment status.
     *
     * @param  Builder<BoatBooking>  $query
     * @return Builder<BoatBooking>
     */
    private function applyUnresolvedPayment(Builder $query): Builder
    {
        return $query
            ->whereNotIn('booking_status', config('booking.groups.closed'))
            ->whereIn('payment_status', config('booking.groups.unresolved_payment'));
    }

    /**
     * Limit bookings to any of the selected entry statuses.
     *
     * @param  Builder<BoatBooking>  $query
     * @param  list<string>  $statuses
     * @return Builder<BoatBooking>
     */
    private function applyEntryStatuses(Builder $query, array $statuses): Builder
    {
        return $query->where(function (Builder $query) use ($statuses): void {
            foreach ($statuses as $status) {
                $query->orWhere(function (Builder $inner) use ($status): void {
                    $this->applyEntryStatus($inner, $status);
                });
            }
        });
    }

    /**
     * Limit bookings to checked_in or not_checked_in.
     *
     * @param  Builder<BoatBooking>  $query
     * @return Builder<BoatBooking>
     */
    private function applyEntryStatus(Builder $query, string $status): Builder
    {
        $activeCheckIns = BoatBookingCheckIn::query()->whereNull('undone_at')->select('booking_id');

        return match ($status) {
            'checked_in' => $query->whereIn('id', $activeCheckIns),
            'not_checked_in' => $query
                ->where('booking_status', '!=', 'cancelled')
                ->whereNotIn('id', $activeCheckIns),
            default => $query,
        };
    }

    /**
     * Split a comma-separated filter value into a non-empty list.
     *
     * @return list<string>
     */
    private function splitFilterValues(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    /**
     * Build a subquery that selects one guest contact column for ordering.
     *
     * @return Builder<BoatBookingContactDetail>
     */
    private function contactColumn(string $column): Builder
    {
        return BoatBookingContactDetail::query()
            ->select($column)
            ->whereColumn('boat_booking_contact_details.booking_id', 'boat_bookings.id');
    }
}
