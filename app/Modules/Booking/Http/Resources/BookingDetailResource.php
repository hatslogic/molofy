<?php

namespace App\Modules\Booking\Http\Resources;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingItem;
use App\Modules\Booking\Models\BoatBookingMove;
use App\Modules\Booking\Models\BoatEmailNotification;
use App\Modules\Booking\Services\BookingStateService;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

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
            'timeline' => $this->timeline($booking, $list['guests']),
        ];
    }

    /**
     * Build the chronological booking process, newest first.
     *
     * @return array<int, array{type: string, occurred_at: string|null, data: array<string, mixed>}>
     */
    private function timeline(BoatBooking $booking, int $guests): array
    {
        return $this->paymentEvents($booking)
            ->prepend($this->event('booking_created', $booking->created_at?->toIso8601String(), [
                'guest_name' => trim("{$booking->contactDetail?->first_name} {$booking->contactDetail?->last_name}"),
                'guests' => $guests,
                'experience' => $booking->departure->experience->title,
            ]))
            ->concat($this->emailEvents($booking))
            ->concat($this->checkInEvents($booking))
            ->concat($this->moveEvents($booking))
            ->concat($this->cancellationEvents($booking))
            ->sortByDesc('occurred_at')
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{type: string, occurred_at: string|null, data: array<string, mixed>}
     */
    private function event(string $type, ?string $occurredAt, array $data): array
    {
        return ['type' => $type, 'occurred_at' => $occurredAt, 'data' => $data];
    }

    /**
     * @return Collection<int, array{type: string, occurred_at: string|null, data: array<string, mixed>}>
     */
    private function paymentEvents(BoatBooking $booking): Collection
    {
        return $booking->payments->flatMap(function (BoatPayment $payment): array {
            $events = match ($payment->status) {
                'succeeded' => [$this->event('payment', ($payment->paid_at ?? $payment->created_at)?->toIso8601String(), [
                    'payment_type' => $payment->payment_type,
                    'amount' => (float) $payment->amount,
                    'currency' => $payment->currency,
                    'provider' => $payment->payment_provider,
                    'reference' => $payment->external_payment_id,
                ])],
                'failed' => [$this->event('payment_failed', $payment->created_at?->toIso8601String(), [
                    'amount' => (float) $payment->amount,
                    'currency' => $payment->currency,
                    'reason' => $payment->failure_reason,
                ])],
                default => [],
            };

            return [
                ...$events,
                ...$payment->refunds->map(fn (BoatRefund $refund): array => $this->event(
                    'refund',
                    ($refund->refunded_at ?? $refund->created_at)?->toIso8601String(),
                    [
                        'amount' => (float) $refund->amount,
                        'currency' => $payment->currency,
                        'status' => $refund->status,
                    ],
                ))->all(),
            ];
        });
    }

    /**
     * @return Collection<int, array{type: string, occurred_at: string|null, data: array<string, mixed>}>
     */
    private function emailEvents(BoatBooking $booking): Collection
    {
        return $booking->notifications
            ->filter(fn (BoatEmailNotification $notification): bool => $notification->sent_at !== null)
            ->map(fn (BoatEmailNotification $notification): array => $this->event(
                'email',
                $notification->sent_at?->toIso8601String(),
                [
                    'template_code' => $notification->template->template_code,
                    'recipient_type' => $notification->recipient_type,
                    'recipient_email' => $notification->recipient_email,
                ],
            ))
            ->values();
    }

    /**
     * @return Collection<int, array{type: string, occurred_at: string|null, data: array<string, mixed>}>
     */
    private function checkInEvents(BoatBooking $booking): Collection
    {
        return $booking->checkIns->flatMap(function (BoatBookingCheckIn $checkIn): array {
            $events = [$this->event('check_in', $checkIn->checked_in_at->toIso8601String(), [
                'method' => $checkIn->scan_method,
                'by' => $checkIn->checkedInBy?->name,
            ])];

            if ($checkIn->undone_at !== null) {
                $events[] = $this->event('check_in_cancelled', $checkIn->undone_at->toIso8601String(), [
                    'reason' => $checkIn->undo_reason,
                    'by' => $checkIn->undoneBy?->name,
                ]);
            }

            return $events;
        });
    }

    /**
     * @return Collection<int, array{type: string, occurred_at: string|null, data: array<string, mixed>}>
     */
    private function moveEvents(BoatBooking $booking): Collection
    {
        return $booking->moves->map(fn (BoatBookingMove $move): array => $this->event(
            'move',
            $move->created_at?->toIso8601String(),
            [
                'from' => $move->oldDeparture->departure_at->format('Y-m-d H:i'),
                'to' => $move->newDeparture->departure_at->format('Y-m-d H:i'),
                'reason' => $move->reason,
                'by' => $move->movedBy->name,
            ],
        ));
    }

    /**
     * @return Collection<int, array{type: string, occurred_at: string|null, data: array<string, mixed>}>
     */
    private function cancellationEvents(BoatBooking $booking): Collection
    {
        return $booking->cancellations->map(fn (BoatBookingCancellation $cancellation): array => $this->event(
            'cancellation',
            $cancellation->created_at?->toIso8601String(),
            [
                'source' => $cancellation->cancellation_source,
                'reason' => $cancellation->reason,
                'refundable_amount' => (float) $cancellation->refundable_amount,
                'currency' => $booking->currency,
                'by' => $cancellation->cancelledBy->name,
            ],
        ));
    }
}
