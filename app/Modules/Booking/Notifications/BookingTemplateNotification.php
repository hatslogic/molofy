<?php

namespace App\Modules\Booking\Notifications;

use App\Modules\Booking\Models\BoatEmailNotification;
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
     * Build the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        BoatEmailNotification::query()->whereKey($this->logId)->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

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
