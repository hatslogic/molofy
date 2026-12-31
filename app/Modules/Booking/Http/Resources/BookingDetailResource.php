<?php

namespace App\Modules\Booking\Http\Resources;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Services\BookingStateService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Full booking data for the admin booking details page.
 *
 * @mixin BoatBooking
 */
class BookingDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var BoatBooking $booking */
        $booking = $this->resource;
        $state = app(BookingStateService::class);
        $list = $state->listState($booking);
        $departure = $booking->departure;
        $boat = $departure->boat;
        $contact = $booking->contactDetail;
        $checkIn = $state->activeCheckIn($booking);

        return [
            'id' => $booking->id,
            'booking_reference' => $booking->booking_reference,
            'booking_status' => $booking->booking_status,
            'payment_status' => $booking->payment_status,
            'entry_status' => $list['entry_status'],
            'currency' => $booking->currency,
            'locale' => $booking->locale,
            'special_requests' => $booking->special_requests,
            'allergies' => $booking->allergies,
            'created_at' => $booking->created_at?->toIso8601String(),
            'free_cancel_until' => $booking->free_cancel_until->toIso8601String(),
            'within_free_period' => $booking->free_cancel_until->isFuture(),
            'deposit_rule_type' => $booking->deposit_rule_type,
            'deposit_percentage' => $booking->deposit_percentage === null ? null : (float) $booking->deposit_percentage,
            'deposit_amount' => (float) $booking->deposit_amount,
            'has_partial_cancellation' => $booking->cancellations->contains(
                fn (BoatBookingCancellation $cancellation): bool => $cancellation->cancellation_type === 'partial',
            ),
            'guest' => [
                'first_name' => $contact?->first_name,
                'last_name' => $contact?->last_name,
                'email' => $contact?->email,
                'mobile_number' => $contact?->mobile_number,
            ],
            'experience' => [
                'title' => $departure->experience->title,
                'boat_name' => $boat->name,
                'boat_type' => $boat->boatType->name,
                'provider_name' => $boat->provider->company_name,
                'departure_date' => $departure->departure_at->format('Y-m-d'),
                'departure_time' => $departure->departure_at->format('H:i'),
                'return_time' => $departure->return_at->format('H:i'),
                'guests' => $list['guests'],
                'items' => $booking->items->map(fn (BoatBookingItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->category_name_snapshot,
                    'quantity' => $item->quantity,
                    'cancelled_quantity' => $item->cancelled_quantity,
                    'unit_price' => (float) $item->unit_price,
                    'line_total' => (float) $item->line_total,
                    'deposit_allocated' => (float) $item->deposit_allocated,
                ])->all(),
            ],
            'payment' => [
                'total_amount' => (float) $booking->total_amount,
                'deposit_paid' => $list['deposit_paid'],
                'balance_due' => $list['balance_due'],
                'external_reference' => $booking->payments->where('status', 'succeeded')->last()?->external_payment_id,
            ],
            'boarding' => [
                'checked_in_at' => $checkIn?->checked_in_at->toIso8601String(),
                'scan_method' => $checkIn?->scan_method,
                'has_ticket' => $booking->ticket !== null && $booking->ticket->revoked_at === null,
            ],
            'notes' => $booking->notes->sortByDesc('id')->values()->map(fn ($note): array => [
                'id' => $note->id,
                'note' => $note->note,
                'author' => $note->user->name,
                'created_at' => $note->created_at?->toIso8601String(),
            ])->all(),
            'abilities' => [
                'can_move' => $state->hasStatus($booking, 'movable') && $checkIn === null,
                'can_resend' => $state->hasStatus($booking, 'confirmed'),
                'can_cancel_check_in' => $checkIn !== null,
                'can_cancel' => $state->hasStatus($booking, 'cancellable'),
            ],
        ];
    }
}
