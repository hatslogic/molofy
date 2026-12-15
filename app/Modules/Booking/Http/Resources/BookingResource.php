<?php

namespace App\Modules\Booking\Http\Resources;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Services\BookingStateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Booking row data for the admin bookings list.
 *
 * @mixin BoatBooking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var BoatBooking $booking */
        $booking = $this->resource;
        $departure = $booking->departure;
        $contact = $booking->contactDetail;
        $state = app(BookingStateService::class)->listState($booking);

        return [
            'id' => $booking->id,
            'booking_reference' => $booking->booking_reference,
            'booking_status' => $booking->booking_status,
            'payment_status' => $state['payment_status'],
            'entry_status' => $state['entry_status'],
            'needs_attention' => $state['needs_attention'],
            'experience_title' => $departure->experience->title,
            'guest_name' => $contact === null ? null : trim("{$contact->first_name} {$contact->last_name}"),
            'guest_email' => $contact?->email,
            'departure_date' => $departure->departure_at->format('Y-m-d'),
            'departure_time' => $departure->departure_at->format('H:i'),
            'provider_name' => $departure->boat->provider->company_name,
            'guests' => $state['guests'],
            'currency' => $booking->currency,
            'total_amount' => (float) $booking->total_amount,
            'deposit_paid' => $state['deposit_paid'],
            'balance_due' => $state['balance_due'],
        ];
    }
}
