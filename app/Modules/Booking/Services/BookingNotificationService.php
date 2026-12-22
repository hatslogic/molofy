<?php

namespace App\Modules\Booking\Services;

use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Models\BoatEmailNotification;
use App\Modules\Booking\Notifications\BookingTemplateNotification;
use App\Modules\Core\Models\EmailTemplate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Business logic for sending and logging booking emails from the admin area.
 */
class BookingNotificationService
{
    /**
     * Template code of the first booking confirmation email.
     */
    public const FIRST_CONFIRMATION = 'boat_booking_confirmation';

    /**
     * Template code of the second confirmation email with the meeting point.
     */
    public const SECOND_CONFIRMATION = 'boat_booking_second_confirmation';

    /**
     * Template code of the booking cancellation email.
     */
    public const CANCELLATION = 'boat_booking_cancellation';

    /**
     * Template code of the booking email for the operator.
     */
    public const OPERATOR_BOOKING = 'boat_operator_booking';

    /**
     * Send the guest the first or second confirmation again.
     */
    public function resendConfirmation(BoatBooking $booking, string $type): bool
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
    private function send(BoatBooking $booking, string $templateCode, string $recipientType, ?string $email, ?int $providerId = null): bool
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
            'deduplication_key' => "admin-resend:{$templateCode}:{$booking->id}:".Str::uuid(),
            'scheduled_at' => now(),
            'status' => 'queued',
            'attempt_count' => 1,
        ]);

        try {
            Notification::route('mail', $email)->notify(new BookingTemplateNotification(
                $this->render($template->subject, $booking),
                $this->render($template->body, $booking),
                $notification->id,
            ));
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
     * Replace {{ placeholder }} tokens with the booking's values.
     */
    private function render(string $text, BoatBooking $booking): string
    {
        $booking->loadMissing(['contactDetail', 'departure.experience', 'departure.boat']);
        $contact = $booking->contactDetail;
        $departure = $booking->departure;
        $timezone = (string) ($departure->boat?->timezone ?: config('app.timezone'));
        $localStart = $departure->departure_at->copy()->setTimezone($timezone);

        $values = [
            'booking_reference' => $booking->booking_reference,
            'guest_name' => $this->escapeMarkdown(trim("{$contact?->first_name} {$contact?->last_name}")),
            'experience' => $this->escapeMarkdown((string) $departure->experience->title),
            'departure_date' => $localStart->format('Y-m-d'),
            'departure_time' => $localStart->format('H:i'),
        ];

        return (string) preg_replace_callback(
            '/\{\{\s*(\w+)\s*\}\}/',
            fn (array $match): string => $values[$match[1]] ?? $match[0],
            $text,
        );
    }

    /**
     * Escape Markdown control characters in interpolated mail template values.
     */
    private function escapeMarkdown(string $value): string
    {
        return addcslashes($value, '\\[]()*_`#>!|');
    }
}
