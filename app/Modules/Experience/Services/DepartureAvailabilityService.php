<?php

namespace App\Modules\Experience\Services;

use App\Modules\Boat\Models\Boat;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Experience\Models\BoatDeparture;
use App\Modules\Experience\Models\BoatExperience;
use App\Modules\Payments\Models\BoatRefund;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type DepartureRow array{id: int, date: string, experience_title: string, experience_type: string, operator: string, start_time: string, end_time: string, boat_name: string, seat_limit: int, booked: int, held: int, checked_in: int, remaining: int, status: string}
 * @phpstan-type DepartureDetail array{id: int, boat_id: int, experience_id: int, date: string, experience_title: string, experience_type: string, operator: string, start_time: string, end_time: string, boat_name: string, boat_capacity: int, can_adjust: bool, can_reopen: bool, can_cancel_bookings: bool, date_reached: bool, closure_reason: string|null, seat_limit: int, booked: int, held: int, checked_in: int, remaining: int, status: string}
 * @phpstan-type BookingRow array{id: int, booking_reference: string, guest_name: string, guests: int, total_amount: string, deposit_amount: string, refund_amount: string|null, currency: string, status: string}
 * @phpstan-type DeparturePage array{data: list<DepartureRow>, current_page: int, per_page: int, total: int}
 * @phpstan-type BookingPage array{data: list<BookingRow>, current_page: int, per_page: int, total: int}
 */
class DepartureAvailabilityService
{
    /** Remaining seats at or below this share of the seat limit are shown as limited. */
    private const LIMITED_SEAT_RATIO = 0.25;

    /** Departures shown per page in the list view. */
    private const LIST_PAGE_SIZE = 15;

    /** Bookings shown per page on the departure details page. */
    private const BOOKING_PAGE_SIZE = 10;

    /** @var list<string> Booking statuses whose seats count against a departure. */
    private const SEAT_CONSUMING_BOOKING_STATUSES = ['confirmed', 'partially_cancelled'];

    /**
     * List the active boats offered in the boat selector.
     *
     * @return list<array{id: int, name: string, subtitle: string}>
     */
    public function boats(): array
    {
        return array_values(Boat::query()
            ->active()
            ->with(['provider:id,company_name', 'boatType'])
            ->orderBy('id')
            ->get()
            ->map(fn (Boat $boat): array => [
                'id' => $boat->id,
                'name' => (string) $boat->name,
                'subtitle' => collect([$boat->boatType?->name, $boat->provider?->company_name])
                    ->filter()
                    ->implode(' · '),
            ])
            ->all());
    }

    /**
     * List the experiences of a boat for the experience dropdown.
     *
     * @param  Boat  $boat  The selected boat.
     * @return list<array{id: int, title: string}>
     */
    public function experiences(Boat $boat): array
    {
        return array_values($boat->experiences()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (BoatExperience $experience): array => [
                'id' => $experience->id,
                'title' => (string) $experience->title,
            ])
            ->all());
    }

    /**
     * Load the departures of one boat for a calendar month, with seat availability.
     *
     * The month is evaluated in the boat's own timezone so the calendar day matches local time.
     *
     * @param  Boat  $boat  The selected boat.
     * @param  int|null  $experienceId  Optional experience filter.
     * @param  string  $month  Month in Y-m format.
     * @return list<DepartureDetail>
     */
    public function monthDepartures(Boat $boat, ?int $experienceId, string $month): array
    {
        $from = Carbon::createFromFormat('!Y-m', $month, $boat->timezone)->startOfMonth();

        $departures = $this->boatDepartures($boat, $experienceId)
            ->departingBetween($from, $from->copy()->addMonth())
            ->get();

        $departures->each(fn (BoatDeparture $departure) => $departure->setRelation('boat', $boat));

        return array_map(
            fn (BoatDeparture $departure, array $row): array => $this->withManagementFlags($departure, $row),
            $departures->all(),
            $this->rows($departures, $boat),
        );
    }

    /**
     * Load one page of a boat's departures for the list view, optionally filtered by booking.
     *
     * @param  Boat  $boat  The selected boat.
     * @param  int|null  $experienceId  Optional experience filter.
     * @param  string  $search  Booking reference, guest name or email; empty for no search.
     * @return DeparturePage
     */
    public function listDepartures(Boat $boat, ?int $experienceId, string $search): array
    {
        $page = $this->boatDepartures($boat, $experienceId)
            ->when($search !== '', fn (Builder $query) => $query->whereHas('bookings', fn (Builder $bookings) => $bookings->matching($search)))
            ->paginate(self::LIST_PAGE_SIZE);

        return [
            'data' => $this->rows($page->getCollection(), $boat),
            'current_page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
        ];
    }

    /**
     * Build the details of one departure: schedule, capacity and seat counts.
     *
     * @param  BoatDeparture  $departure  The departure to describe.
     * @return DepartureDetail
     */
    public function detail(BoatDeparture $departure): array
    {
        $departure->loadMissing(['experience.experienceType', 'boat.provider:id,company_name']);

        $row = $this->rows($departure->newCollection([$departure]), $departure->boat)[0];

        return $this->withManagementFlags($departure, $row);
    }

    /**
     * Attach capacity and action flags used by the departure management UI.
     *
     * @param  BoatDeparture  $departure  The departure behind the row.
     * @param  DepartureRow  $row  Seat counts and schedule already built for this departure.
     * @return DepartureDetail
     */
    private function withManagementFlags(BoatDeparture $departure, array $row): array
    {
        $dateReached = $departure->dateReached();

        return [
            'boat_id' => $departure->boat_id,
            'experience_id' => $departure->experience_id,
            'boat_capacity' => $departure->physical_capacity,
            'can_adjust' => $departure->status === 'open' && ! $dateReached,
            'can_reopen' => $departure->status === 'closed' && ! $dateReached,
            'can_cancel_bookings' => ! $dateReached && $row['checked_in'] === 0,
            'date_reached' => $dateReached,
            'closure_reason' => $departure->closure_reason,
        ] + $row;
    }

    /**
     * Load one page of the bookings made on a departure, optionally filtered by search text.
     *
     * Guests count every unit still booked; the refund is the total refundable on cancellations.
     *
     * @param  BoatDeparture  $departure  The departure whose bookings are listed.
     * @param  string  $search  Booking reference, guest name or email; empty for no search.
     * @return BookingPage
     */
    public function bookings(BoatDeparture $departure, string $search): array
    {
        $page = BoatBooking::query()
            ->with(['contactDetail', 'items', 'cancellations.refunds'])
            ->where('departure_id', $departure->id)
            ->matching($search)
            ->orderBy('id')
            ->paginate(self::BOOKING_PAGE_SIZE);

        return [
            'data' => array_values($page->getCollection()
                ->map(fn (BoatBooking $booking): array => [
                    'id' => $booking->id,
                    'booking_reference' => (string) $booking->booking_reference,
                    'guest_name' => trim($booking->contactDetail?->first_name.' '.$booking->contactDetail?->last_name),
                    'guests' => (int) $booking->items->sum('quantity') - (int) $booking->items->sum('cancelled_quantity'),
                    'total_amount' => (string) $booking->total_amount,
                    'deposit_amount' => (string) $booking->deposit_amount,
                    'refund_amount' => $booking->cancellations->isEmpty() ? null : number_format((float) $booking->cancellations->sum('refundable_amount'), 2, '.', ''),
                    'currency' => (string) $booking->currency,
                    'status' => $this->bookingDisplayStatus($booking),
                ])
                ->all()),
            'current_page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
        ];
    }

    /**
     * Work out the booking status shown in the list, turning refunded cancellations into refund states.
     *
     * @param  BoatBooking  $booking  Booking loaded with its cancellations and refunds.
     * @return string The booking status, or refunded / refund_pending for cancelled bookings with refunds.
     */
    private function bookingDisplayStatus(BoatBooking $booking): string
    {
        $refunds = $booking->cancellations->flatMap(fn (BoatBookingCancellation $cancellation) => $cancellation->refunds);

        if ($booking->booking_status !== 'cancelled' || $refunds->isEmpty()) {
            return (string) $booking->booking_status;
        }

        return $refunds->every(fn (BoatRefund $refund): bool => $refund->status === 'succeeded') ? 'refunded' : 'refund_pending';
    }

    /**
     * Change the number of places offered on a departure.
     *
     * The limit may not fall below the sold and reserved places or exceed the boat capacity.
     * The departure row is locked so seats cannot be taken between the check and the save.
     *
     * @param  BoatDeparture  $departure  The departure to update.
     * @param  int  $seatLimit  The new number of assigned places.
     *
     * @throws ValidationException When the departure is closed, its date has been reached, or the limit is outside the allowed range.
     */
    public function adjustSeatLimit(BoatDeparture $departure, int $seatLimit): void
    {
        DB::transaction(function () use ($departure, $seatLimit): void {
            $locked = BoatDeparture::query()->lockForUpdate()->findOrFail($departure->id);

            if ($locked->dateReached()) {
                throw ValidationException::withMessages([
                    'seat_limit' => __('Assigned places cannot be changed once the departure date is reached.'),
                ]);
            }

            if ($locked->status !== 'open') {
                throw ValidationException::withMessages([
                    'seat_limit' => __('Assigned places can be changed only while this departure is open.'),
                ]);
            }

            $taken = (int) ($this->bookedSeats([$locked->id])[$locked->id] ?? 0)
                + (int) ($this->heldSeats([$locked->id])[$locked->id] ?? 0);

            if ($seatLimit < $taken) {
                throw ValidationException::withMessages([
                    'seat_limit' => __('Assigned places cannot be lower than the :count sold or reserved places.', ['count' => $taken]),
                ]);
            }

            if ($seatLimit > $locked->physical_capacity) {
                throw ValidationException::withMessages([
                    'seat_limit' => __('Assigned places cannot exceed the boat capacity of :count.', ['count' => $locked->physical_capacity]),
                ]);
            }

            $locked->update(['seat_limit' => $seatLimit]);
        });
    }

    /**
     * Remaining bookable seats for each departure id (seat limit minus booked and held).
     *
     * @param  list<int>  $departureIds
     * @param  int|null  $exceptBookingId  Ignore this booking's active hold (wizard re-check).
     * @return array<int, int>
     */
    public function remainingSeats(array $departureIds, ?int $exceptBookingId = null): array
    {
        if ($departureIds === []) {
            return [];
        }

        $departures = BoatDeparture::query()
            ->whereIn('id', $departureIds)
            ->get(['id', 'seat_limit']);

        $booked = $this->bookedSeats($departureIds);
        $held = $this->heldSeats($departureIds, $exceptBookingId);

        $remaining = [];

        foreach ($departures as $departure) {
            $remaining[(int) $departure->id] = max(
                0,
                (int) $departure->seat_limit
                    - (int) ($booked[$departure->id] ?? 0)
                    - (int) ($held[$departure->id] ?? 0),
            );
        }

        return $remaining;
    }

    /**
     * Start a chronological departures query for a boat, optionally limited to one experience.
     *
     * @return Builder<BoatDeparture>
     */
    private function boatDepartures(Boat $boat, ?int $experienceId): Builder
    {
        return BoatDeparture::query()
            ->with('experience.experienceType')
            ->where('boat_id', $boat->id)
            ->when($experienceId !== null, fn (Builder $query) => $query->where('experience_id', $experienceId))
            ->orderBy('departure_at');
    }

    /**
     * Turn departures into display rows with seat counts and status.
     *
     * @param  EloquentCollection<int, BoatDeparture>  $departures
     * @return list<DepartureRow>
     */
    private function rows(EloquentCollection $departures, Boat $boat): array
    {
        $boat->loadMissing('provider:id,company_name');

        $ids = array_values($departures->map(fn (BoatDeparture $departure): int => $departure->id)->all());
        $booked = $this->bookedSeats($ids);
        $held = $this->heldSeats($ids);
        $checkedIn = $this->checkedInSeats($ids);

        return array_values($departures
            ->map(function (BoatDeparture $departure) use ($boat, $booked, $held, $checkedIn): array {
                $start = $departure->departure_at->copy()->setTimezone($boat->timezone);
                $bookedSeats = (int) ($booked[$departure->id] ?? 0);
                $heldSeats = (int) ($held[$departure->id] ?? 0);
                $remaining = max(0, $departure->seat_limit - $bookedSeats - $heldSeats);

                return [
                    'id' => $departure->id,
                    'date' => $start->toDateString(),
                    'experience_title' => (string) $departure->experience->title,
                    'experience_type' => (string) $departure->experience->experienceType?->name,
                    'operator' => (string) $boat->provider?->company_name,
                    'start_time' => $start->format('H:i'),
                    'end_time' => $departure->return_at->copy()->setTimezone($boat->timezone)->format('H:i'),
                    'boat_name' => (string) $boat->name,
                    'seat_limit' => $departure->seat_limit,
                    'booked' => $bookedSeats,
                    'held' => $heldSeats,
                    'checked_in' => (int) ($checkedIn[$departure->id] ?? 0),
                    'remaining' => $remaining,
                    'status' => $this->displayStatus($departure, $remaining),
                ];
            })
            ->all());
    }

    /**
     * Work out the status shown in the calendar for a departure.
     *
     * @param  BoatDeparture  $departure  The departure being displayed.
     * @param  int  $remaining  Seats still available.
     * @return string One of closed, sold_out, limited or available.
     */
    private function displayStatus(BoatDeparture $departure, int $remaining): string
    {
        if ($departure->status !== 'open') {
            return 'closed';
        }

        if ($remaining === 0) {
            return 'sold_out';
        }

        if ($remaining <= $departure->seat_limit * self::LIMITED_SEAT_RATIO) {
            return 'limited';
        }

        return 'available';
    }

    /**
     * Sum the seats taken by confirmed bookings per departure, ignoring cancelled quantities.
     *
     * @param  list<int>  $departureIds
     * @return array<int, int|string> Booked seats keyed by departure id.
     */
    private function bookedSeats(array $departureIds): array
    {
        return BoatBookingItem::query()
            ->join('boat_bookings', 'boat_bookings.id', '=', 'boat_booking_items.booking_id')
            ->whereIn('boat_bookings.departure_id', $departureIds)
            ->whereIn('boat_bookings.booking_status', self::SEAT_CONSUMING_BOOKING_STATUSES)
            ->where('boat_booking_items.consumes_seat_snapshot', true)
            ->groupBy('boat_bookings.departure_id')
            ->selectRaw('boat_bookings.departure_id as departure_id, SUM(boat_booking_items.quantity - boat_booking_items.cancelled_quantity) as seats')
            ->pluck('seats', 'departure_id')
            ->all();
    }

    /**
     * Sum the seats reserved by unexpired active holds per departure.
     *
     * @param  list<int>  $departureIds
     * @param  int|null  $exceptBookingId  Booking whose active hold should not count.
     * @return array<int, int|string> Held seats keyed by departure id.
     */
    private function heldSeats(array $departureIds, ?int $exceptBookingId = null): array
    {
        return BoatBookingHold::query()
            ->whereIn('departure_id', $departureIds)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->when(
                $exceptBookingId !== null,
                fn ($query) => $query->where('booking_id', '!=', $exceptBookingId),
            )
            ->groupBy('departure_id')
            ->selectRaw('departure_id, SUM(seat_count) as seats')
            ->pluck('seats', 'departure_id')
            ->all();
    }

    /**
     * Sum the seats of active (not undone) check-ins per departure.
     *
     * @param  list<int>  $departureIds
     * @return array<int, int|string> Checked-in seats keyed by departure id.
     */
    private function checkedInSeats(array $departureIds): array
    {
        return BoatBookingCheckIn::query()
            ->whereIn('departure_id', $departureIds)
            ->whereNull('undone_at')
            ->groupBy('departure_id')
            ->selectRaw('departure_id, SUM(seat_count) as seats')
            ->pluck('seats', 'departure_id')
            ->all();
    }
}
