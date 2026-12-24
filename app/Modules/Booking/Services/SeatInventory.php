<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\DTOs\SeatCount;
use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingHold;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Experience\Models\BoatDeparture;

/**
 * Calculate booked, held, checked-in and remaining seats for departures.
 */
final class SeatInventory
{
    /**
     * Load seat counts for the given departure ids.
     *
     * @param  list<int>  $departureIds
     * @return array<int, SeatCount>
     */
    public function forDepartures(array $departureIds, ?int $ignoreBookingId = null): array
    {
        if ($departureIds === []) {
            return [];
        }

        $departures = BoatDeparture::query()
            ->whereIn('id', $departureIds)
            ->get(['id', 'seat_limit']);

        $booked = $this->bookedSeats($departureIds);
        $held = $this->heldSeats($departureIds, $ignoreBookingId);
        $checkedIn = $this->checkedInSeats($departureIds);
        $counts = [];

        foreach ($departures as $departure) {
            $limit = (int) $departure->seat_limit;
            $bookedSeats = (int) ($booked[$departure->id] ?? 0);
            $heldSeats = (int) ($held[$departure->id] ?? 0);

            $counts[(int) $departure->id] = new SeatCount(
                limit: $limit,
                booked: $bookedSeats,
                held: $heldSeats,
                checkedIn: (int) ($checkedIn[$departure->id] ?? 0),
                remaining: max(0, $limit - $bookedSeats - $heldSeats),
            );
        }

        return $counts;
    }

    /**
     * Remaining bookable seats on one departure.
     */
    public function remaining(BoatDeparture $departure, ?int $ignoreBookingId = null): int
    {
        $count = $this->forDepartures([(int) $departure->id], $ignoreBookingId)[(int) $departure->id] ?? null;

        return $count === null ? 0 : $count->remaining;
    }

    /**
     * Sum seats taken by seat-taking bookings, ignoring cancelled quantities.
     *
     * @param  list<int>  $departureIds
     * @return array<int|string, int|string>
     */
    private function bookedSeats(array $departureIds): array
    {
        return BoatBookingItem::query()
            ->join('boat_bookings', 'boat_bookings.id', '=', 'boat_booking_items.booking_id')
            ->whereIn('boat_bookings.departure_id', $departureIds)
            ->whereIn('boat_bookings.booking_status', BookingStatus::seatTaking())
            ->where('boat_booking_items.consumes_seat_snapshot', true)
            ->groupBy('boat_bookings.departure_id')
            ->selectRaw('boat_bookings.departure_id as departure_id, SUM(boat_booking_items.quantity - boat_booking_items.cancelled_quantity) as seats')
            ->pluck('seats', 'departure_id')
            ->all();
    }

    /**
     * Sum seats reserved by unexpired active holds.
     *
     * @param  list<int>  $departureIds
     * @return array<int|string, int|string>
     */
    private function heldSeats(array $departureIds, ?int $ignoreBookingId = null): array
    {
        return BoatBookingHold::query()
            ->whereIn('departure_id', $departureIds)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->when(
                $ignoreBookingId !== null,
                fn ($query) => $query->where('booking_id', '!=', $ignoreBookingId),
            )
            ->groupBy('departure_id')
            ->selectRaw('departure_id, SUM(seat_count) as seats')
            ->pluck('seats', 'departure_id')
            ->all();
    }

    /**
     * Sum seats from check-ins that have not been undone.
     *
     * @param  list<int>  $departureIds
     * @return array<int|string, int|string>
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
