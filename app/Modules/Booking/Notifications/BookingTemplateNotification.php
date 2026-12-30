<?php

namespace App\Modules\Booking\Notifications;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\BoatEmailNotification;
use App\Modules\Booking\Services\BookingHistory;
use App\Modules\Booking\Services\BookingNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Throwable;

/**
 * Queues an already rendered booking email template to a guest or provider.
 */
class BookingTemplateNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new booking template notification instance.
     */
    public function __construct(
        public readonly string $subjectLine,
        public readonly string $body,
        public readonly int $logId,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Send boarding details only to the current guest of an eligible booking.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $log = BoatEmailNotification::query()->find($this->logId);

        if ($log === null) {
            return false;
        }

        if (! str_starts_with((string) $log->deduplication_key, 'boarding-details:')) {
            return true;
        }

        $booking = $log->booking()->with(['contactDetail', 'departure'])->first();
        $departure = $booking === null ? null : $booking->departure;
        $contact = $booking === null ? null : $booking->contactDetail;

        if (
            $booking !== null
            && $departure !== null
            && $contact !== null
            && in_array($booking->booking_status, BookingStatus::confirmed(), true)
            && $departure->status !== 'cancelled'
            && $log->deduplication_key === "boarding-details:{$booking->id}:{$booking->departure_id}"
            && $contact->email === $log->recipient_email
            && $departure->departure_at->isFuture()
            && $departure->departure_at->lt(now(BookingNotificationService::BOARDING_TIMEZONE)->startOfDay()->addDay())
        ) {
            return true;
        }

        $log->update([
            'status' => 'cancelled',
            'deduplication_key' => "{$log->deduplication_key}:cancelled:{$log->id}",
        ]);

        return false;
    }

    /**
     * Build the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        BoatEmailNotification::query()->whereKey($this->logId)->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $log = BoatEmailNotification::query()->with(['booking', 'template'])->find($this->logId);

        if ($log?->booking !== null) {
            app(BookingHistory::class)->email($log->booking, $log);
        }

        return (new MailMessage)
            ->subject($this->subjectLine)
            ->markdown('mail.booking-template', [
                'subjectLine' => $this->subjectLine,
                'body' => $this->body,
            ]);
    }

    /**
     * Mark the delivery log as failed when the queued notification fails.
     */
    public function failed(?Throwable $exception): void
    {
        BoatEmailNotification::query()->whereKey($this->logId)->update([
            'status' => 'failed',
            'failure_reason' => $exception?->getMessage(),
        ]);
    }
}
