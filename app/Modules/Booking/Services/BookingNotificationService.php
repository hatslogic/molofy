<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatEmailNotification;
use App\Modules\Booking\Notifications\BookingTemplateNotification;
use App\Modules\Core\Models\EmailTemplate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Business logic for sending and logging booking emails.
 */
class BookingNotificationService
{
    /**
     * Template code of the first booking confirmation email.
     */
    public const FIRST_CONFIRMATION = 'boat_booking_confirmation';

    /**
     * Template code of the second confirmation email with the boarding details.
     */
    public const SECOND_CONFIRMATION = 'boat_booking_second_confirmation';

    /**
     * Use Italy's local timezone instead of UTC so boarding details are sent at midnight
     * for departures on the same local day, including during daylight saving time.
     */
    public const BOARDING_TIMEZONE = 'Europe/Rome';

    /**
     * Template code of the booking cancellation email.
     */
    public const CANCELLATION = 'boat_booking_cancellation';

    /**
     * Template code of the booking email for the operator.
     */
    public const OPERATOR_BOOKING = 'boat_operator_booking';

    /**
     * Send the guest the first or second confirmation email.
     */
    public function sendConfirmation(BoatBooking $booking, string $type = 'first'): bool
    {
        $booking->loadMissing('contactDetail');

        return $this->send(
            $booking,
            $type === 'second' ? self::SECOND_CONFIRMATION : self::FIRST_CONFIRMATION,
            'guest',
            $booking->contactDetail?->email,
        );
    }

    /**
     * Send the scheduled boarding details email once for the booking's departure.
     */
    public function sendBoardingDetails(BoatBooking $booking): bool
    {
        $booking->loadMissing('contactDetail');

        try {
            return $this->send(
                $booking,
                self::SECOND_CONFIRMATION,
                'guest',
                $booking->contactDetail?->email,
                deduplicationKey: "boarding-details:{$booking->id}:{$booking->departure_id}",
            );
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }

    /**
     * Send the operator the booking email again.
     */
    public function resendOperatorEmail(BoatBooking $booking): bool
    {
        $booking->loadMissing('departure.boat.provider');
        $provider = $booking->departure->boat->provider;

        return $this->send($booking, self::OPERATOR_BOOKING, 'provider', $provider->email, $provider->id);
    }

    /**
     * Send the guest the cancellation email.
     */
    public function sendCancellation(BoatBooking $booking): bool
    {
        $booking->loadMissing('contactDetail');

        return $this->send($booking, self::CANCELLATION, 'guest', $booking->contactDetail?->email);
    }

    /**
     * Render the template in the booking's language, send it and log the attempt.
     */
    private function send(BoatBooking $booking, string $templateCode, string $recipientType, ?string $email, ?int $providerId = null, ?string $deduplicationKey = null): bool
    {
        $template = $this->findTemplate($templateCode, $booking->locale);

        if ($template === null || blank($email)) {
            return false;
        }

        $notification = BoatEmailNotification::query()->create([
            'booking_id' => $booking->id,
            'provider_id' => $providerId,
            'recipient_type' => $recipientType,
            'recipient_email' => $email,
            'template_id' => $template->id,
            'locale' => $template->locale,
            'deduplication_key' => $deduplicationKey ?? "admin-resend:{$templateCode}:{$booking->id}:".Str::uuid(),
            'scheduled_at' => now(),
            'status' => 'queued',
            'attempt_count' => 1,
        ]);

        try {
            $body = $this->render($template->body, $booking, escape: true);

            if ($templateCode === self::SECOND_CONFIRMATION) {
                $body .= "\n\n".$this->boardingDetails($booking, $template->locale);
            }

            Notification::route('mail', $email)->notify((new BookingTemplateNotification(
                $this->render($template->subject, $booking),
                $body,
                $notification->id,
            ))->locale($template->locale));
        } catch (Throwable $exception) {
            report($exception);
            $notification->update(['status' => 'failed', 'failure_reason' => $exception->getMessage()]);

            return false;
        }

        return true;
    }

    /**
     * Find the active template in the booking's language, falling back to English.
     */
    private function findTemplate(string $code, string $locale): ?EmailTemplate
    {
        return EmailTemplate::query()
            ->where('template_code', $code)
            ->where('is_active', true)
            ->whereIn('locale', [$locale, 'en'])
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])
            ->first();
    }

    /**
     * Build the localized boarding details from the booking's departure and boat.
     */
    private function boardingDetails(BoatBooking $booking, string $locale): string
    {
        $booking->loadMissing(['departure.experience', 'departure.boat']);
        $departure = $booking->departure;
        $boat = $departure->boat;
        $timezone = (string) ($boat->timezone ?: config('app.timezone'));

        $details = [
            __('Experience', [], $locale) => $departure->experience->getTranslation('title', $locale),
            __('Departure', [], $locale) => $departure->departure_at->copy()->setTimezone($timezone)->format('Y-m-d H:i')." ({$timezone})",
            __('Boat', [], $locale) => $boat->getTranslation('name', $locale),
            __('Meeting point', [], $locale) => $boat->getTranslation('exact_meeting_point', $locale),
            __('Meeting instructions', [], $locale) => $boat->getTranslation('meeting_instructions', $locale),
            __('Skipper', [], $locale) => implode(', ', array_filter([(string) $boat->skipper_name, (string) $boat->skipper_phone])),
        ];

        $lines = [];

        foreach ($details as $label => $value) {
            if (is_string($value) && filled($value)) {
                $lines[] = "{$label}: ".addcslashes($value, '\\\\`*_[]');
            }
        }

        return implode("\n", $lines)."\n\n".__('Please arrive at the meeting point 20 minutes before departure. The boat cannot wait for late guests.', [], $locale);
    }

    /**
     * Replace {{ placeholder }} tokens with the booking's values, optionally escaping Markdown in them.
     */
    private function render(string $text, BoatBooking $booking, bool $escape = false): string
    {
        $booking->loadMissing(['contactDetail', 'departure.experience']);
        $contact = $booking->contactDetail;

        $values = [
            'booking_reference' => $booking->booking_reference,
            'guest_name' => trim("{$contact?->first_name} {$contact?->last_name}"),
            'experience' => $booking->departure->experience->title,
            'departure_date' => $booking->departure->departure_at->format('Y-m-d'),
            'departure_time' => $booking->departure->departure_at->format('H:i'),
        ];

        return (string) preg_replace_callback(
            '/\{\{\s*(\w+)\s*\}\}/',
            function (array $match) use ($values, $escape): string {
                $value = $values[$match[1]] ?? $match[0];

                return $escape ? addcslashes($value, '\\\\`*_[]') : $value;
            },
            $text,
        );
    }
}
