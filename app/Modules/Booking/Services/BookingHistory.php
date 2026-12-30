<?php

namespace App\Modules\Booking\Services;

use App\Modules\Auth\Models\User;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatBookingCancellation;
use App\Modules\Booking\Models\BoatBookingCheckIn;
use App\Modules\Booking\Models\BoatBookingMove;
use App\Modules\Booking\Models\BoatEmailNotification;
use App\Modules\Core\Models\Activity;
use App\Modules\Payments\Models\BoatPayment;
use App\Modules\Payments\Models\BoatRefund;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * Writes booking actions to the activity log and reads them back for the details page.
 */
class BookingHistory
{
    public const LOG = 'boat_booking';

    /** @var list<string> */
    private const PROCESS = [
        'booking_created',
        'payment',
        'payment_failed',
        'refund',
        'email',
        'check_in',
        'check_in_cancelled',
        'move',
        'cancellation',
    ];

    /**
     * Create a new booking history writer.
     */
    public function __construct(
        private readonly BookingStateService $state,
    ) {}

    /**
     * Record one booking action.
     *
     * @param  array<string, mixed>  $properties
     */
    public function record(
        BoatBooking $booking,
        string $event,
        ?User $user = null,
        array $properties = [],
        ?DateTimeInterface $occurredAt = null,
    ): void {
        $descriptions = $this->descriptions($event, $properties, $booking);
        $log = activity(self::LOG)
            ->performedOn($booking)
            ->event($event)
            ->withProperties($properties)
            ->tap(function (Activity $activity) use ($descriptions): void {
                $activity->descriptions = $descriptions;
            });

        if ($user !== null) {
            $log->causedBy($user);
        }

        if ($occurredAt !== null) {
            $log->createdAt($occurredAt);
        }

        $log->log($event);
    }

    /**
     * Record that the booking was created.
     */
    public function created(BoatBooking $booking): void
    {
        $booking->loadMissing(['contactDetail', 'items', 'departure.experience']);

        $this->record($booking, 'booking_created', properties: [
            'guest_name' => $this->guestName($booking) ?? '',
            'guests' => $this->state->guestCount($booking),
            'experience' => (string) $booking->departure->experience->title,
        ], occurredAt: $booking->created_at);
    }

    /**
     * Record a succeeded or failed payment.
     */
    public function payment(BoatBooking $booking, BoatPayment $payment): void
    {
        if (! in_array($payment->status, ['succeeded', 'failed'], true)) {
            return;
        }

        if ($payment->status === 'failed') {
            $this->record($booking, 'payment_failed', properties: [
                'amount' => (float) $payment->amount,
                'currency' => $payment->currency,
                'reason' => $payment->failure_reason,
            ], occurredAt: $payment->created_at);

            return;
        }

        $this->record($booking, 'payment', properties: [
            'payment_type' => $payment->payment_type,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'provider' => $payment->payment_provider,
            'reference' => $payment->external_payment_id,
        ], occurredAt: $payment->paid_at ?? $payment->created_at);
    }

    /**
     * Record a queued refund.
     */
    public function refund(BoatBooking $booking, BoatRefund $refund, ?User $user = null): void
    {
        $refund->loadMissing('payment');

        $this->record($booking, 'refund', $user, [
            'amount' => (float) $refund->amount,
            'currency' => $refund->payment->currency,
            'status' => $refund->status,
        ], $refund->refunded_at ?? $refund->created_at);
    }

    /**
     * Record a sent booking email.
     */
    public function email(BoatBooking $booking, BoatEmailNotification $notification): void
    {
        $notification->loadMissing('template');

        $this->record($booking, 'email', properties: [
            'template_code' => $notification->template->template_code,
            'recipient_type' => $notification->recipient_type,
            'recipient_email' => $notification->recipient_email,
        ], occurredAt: $notification->sent_at);
    }

    /**
     * Record a guest check-in.
     */
    public function checkIn(BoatBooking $booking, BoatBookingCheckIn $checkIn, ?User $user = null): void
    {
        $this->record($booking, 'check_in', $user, [
            'method' => $checkIn->scan_method,
            'by' => $user?->name,
        ], $checkIn->checked_in_at);
    }

    /**
     * Record a cancelled check-in.
     */
    public function checkInCancelled(BoatBooking $booking, BoatBookingCheckIn $checkIn, User $user): void
    {
        $this->record($booking, 'check_in_cancelled', $user, [
            'reason' => $checkIn->undo_reason,
            'by' => $user->name,
        ], $checkIn->undone_at);
    }

    /**
     * Record a departure move.
     */
    public function moved(BoatBooking $booking, BoatBookingMove $move, User $user): void
    {
        $move->loadMissing(['oldDeparture', 'newDeparture']);

        $this->record($booking, 'move', $user, [
            'from' => $move->oldDeparture->departure_at->format('Y-m-d H:i'),
            'to' => $move->newDeparture->departure_at->format('Y-m-d H:i'),
            'reason' => $move->reason,
            'by' => $user->name,
        ], $move->created_at);
    }

    /**
     * Record a cancellation.
     */
    public function cancelled(BoatBooking $booking, BoatBookingCancellation $cancellation, User $user): void
    {
        $this->record($booking, 'cancellation', $user, [
            'source' => $cancellation->cancellation_source,
            'reason' => $cancellation->reason,
            'refundable_amount' => (float) $cancellation->refundable_amount,
            'currency' => $booking->currency,
            'by' => $user->name,
        ], $cancellation->created_at);
    }

    /**
     * Return the booking process, newest first.
     *
     * @return array<int, array{type: string, occurred_at: string|null, data: array<string, mixed>}>
     */
    public function timeline(BoatBooking $booking): array
    {
        return $this->rows($booking)
            ->whereIn('event', self::PROCESS)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Activity $activity) use ($booking): array {
                $data = $activity->properties?->toArray() ?? [];

                if ($activity->event === 'booking_created') {
                    $booking->loadMissing(['contactDetail', 'items', 'departure.experience']);
                    $data['guest_name'] = $this->guestName($booking) ?? '';
                    $data['guests'] = $this->state->guestCount($booking);
                    $data['experience'] = (string) $booking->departure->experience->title;
                }

                return [
                    'type' => (string) $activity->event,
                    'occurred_at' => $activity->created_at?->toIso8601String(),
                    'data' => $data,
                ];
            })
            ->all();
    }

    /**
     * Guest name stored when no user caused the action.
     */
    private function guestName(BoatBooking $booking): ?string
    {
        $booking->loadMissing('contactDetail');
        $contact = $booking->contactDetail;
        $name = $contact === null ? '' : trim($contact->first_name.' '.$contact->last_name);

        return $name !== '' ? $name : null;
    }

    /**
     * Activity rows for one booking.
     *
     * @return Builder<Activity>
     */
    private function rows(BoatBooking $booking): Builder
    {
        return Activity::query()
            ->where('log_name', self::LOG)
            ->where('subject_type', BoatBooking::class)
            ->where('subject_id', $booking->id);
    }

    /**
     * Build the translated sentence for each shipped locale.
     *
     * @param  array<string, mixed>  $data
     * @return array{en: string, de: string, it: string}
     */
    private function descriptions(string $event, array $data, BoatBooking $booking): array
    {
        $descriptions = [];

        foreach (['en', 'de', 'it'] as $locale) {
            $descriptions[$locale] = $this->sentence($event, $data, $booking, $locale);
        }

        return $descriptions;
    }

    /**
     * Translate one history sentence.
     *
     * @param  array<string, mixed>  $data
     */
    private function sentence(string $event, array $data, BoatBooking $booking, string $locale): string
    {
        $currency = (string) ($data['currency'] ?? $booking->currency);
        $amount = $this->money($data['amount'] ?? $data['refundable_amount'] ?? 0, $currency, $locale);

        return match ($event) {
            'booking_created' => __(':name has reserved :count places for :experience.', [
                'name' => (string) ($data['guest_name'] ?? ''),
                'count' => (string) ($data['guests'] ?? ''),
                'experience' => $this->experienceTitle($booking, $locale, (string) ($data['experience'] ?? '')),
            ], $locale),
            'payment' => __(':amount recorded via :provider (:reference).', [
                'amount' => $amount,
                'provider' => (string) ($data['provider'] ?? ''),
                'reference' => $this->text($data, 'reference', '—'),
            ], $locale),
            'payment_failed' => $this->text($data, 'reason', $amount),
            'refund' => __(':amount refund is :status.', [
                'amount' => $amount,
                'status' => $this->refundStatus((string) ($data['status'] ?? ''), $locale),
            ], $locale),
            'email' => __('Email sent to :email.', [
                'email' => (string) ($data['recipient_email'] ?? ''),
            ], $locale),
            'check_in' => ($data['method'] ?? '') === 'qr'
                ? __('QR ticket scanned at boarding.', locale: $locale)
                : __('Checked in manually.', locale: $locale),
            'check_in_cancelled' => __(':reason (by :by)', [
                'reason' => (string) ($data['reason'] ?? ''),
                'by' => (string) (($data['by'] ?? '') !== '' ? $data['by'] : '—'),
            ], $locale),
            'move' => __('Moved from :from to :to by :by. Reason: :reason', [
                'from' => $this->departure((string) ($data['from'] ?? ''), $locale),
                'to' => $this->departure((string) ($data['to'] ?? ''), $locale),
                'by' => (string) ($data['by'] ?? ''),
                'reason' => (string) ($data['reason'] ?? ''),
            ], $locale),
            'cancellation' => __('Cancelled by :by (:source). :reason Refundable: :amount.', [
                'by' => (string) ($data['by'] ?? ''),
                'source' => $this->source((string) ($data['source'] ?? ''), $locale),
                'reason' => (string) ($data['reason'] ?? ''),
                'amount' => $amount,
            ], $locale),
            'note' => (string) ($data['note'] ?? __('Note Added', locale: $locale)),
            'contact_updated' => __('Contact Updated', locale: $locale),
            default => $event,
        };
    }

    /**
     * Format money for a stored history sentence.
     */
    private function money(mixed $amount, string $currency, string $locale): string
    {
        return Number::currency((float) $amount, $currency !== '' ? $currency : 'EUR', $locale) ?: (string) $amount;
    }

    /**
     * Format a Y-m-d H:i departure for a stored history sentence.
     */
    private function departure(string $value, string $locale): string
    {
        if ($value === '') {
            return '';
        }

        $at = Carbon::createFromFormat('Y-m-d H:i', $value);

        if (! $at instanceof Carbon) {
            return $value;
        }

        $at->locale($locale);

        return $at->isoFormat('LLL');
    }

    /**
     * Read a non-empty history value as text.
     *
     * @param  array<string, mixed>  $data
     */
    private function text(array $data, string $key, string $fallback = ''): string
    {
        $value = $data[$key] ?? null;

        return is_scalar($value) && (string) $value !== '' ? (string) $value : $fallback;
    }

    /**
     * Experience title in the requested locale.
     */
    private function experienceTitle(BoatBooking $booking, string $locale, string $fallback): string
    {
        $booking->loadMissing('departure.experience');
        $experience = $booking->departure->experience ?? null;

        if ($experience === null) {
            return $fallback;
        }

        return (string) $experience->getTranslation('title', $locale);
    }

    /**
     * Translate a refund status for a stored history sentence.
     */
    private function refundStatus(string $status, string $locale): string
    {
        return match ($status) {
            'succeeded' => __('Paid Out', locale: $locale),
            'pending' => __('pending', locale: $locale),
            default => $status,
        };
    }

    /**
     * Translate a cancellation source for a stored history sentence.
     */
    private function source(string $source, string $locale): string
    {
        return match ($source) {
            'guest' => __('Guest Request', locale: $locale),
            'provider' => __('Operator / Provider', locale: $locale),
            'weather' => __('Weather', locale: $locale),
            'no_show' => __('No-show', locale: $locale),
            'other' => __('Other', locale: $locale),
            default => $source,
        };
    }
}
