<?php

namespace App\Modules\Dashboard\Http\Resources;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Http\Resources\BookingResource;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Services\BookingStateService;
use Illuminate\Http\Request;

/**
 * Booking row data for the down payment dashboard.
 *
 * @mixin BoatBooking
 */
class DashboardBookingResource extends BookingResource
{
    /**
     * Add the refund amount and combined status to the booking row.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var BoatBooking $booking */
        $booking = $this->resource;
        $state = app(BookingStateService::class);
        $data = parent::toArray($request);

        if ($booking->booking_status === BookingStatus::Cancelled->value) {
            $data['guests'] = (int) $booking->items->sum('quantity');
        }

        return [
            ...$data,
            'refund_amount' => $state->refundAmount($booking),
            'status' => $state->displayStatus($booking),
        ];
    }
}
