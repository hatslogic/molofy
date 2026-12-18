<?php

namespace App\Modules\Provider\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a provider's operators their new private scan link and PIN.
 */
class ProviderScanAccessNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new scan access notification instance.
     */
    public function __construct(
        public readonly string $contactPerson,
        public readonly string $providerName,
        public readonly string $link,
        public readonly string $pin,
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
        return (new MailMessage)
            ->subject(__('Your New Scan Link And PIN'))
            ->markdown('mail.provider-scan-access', [
                'contactPerson' => $this->contactPerson,
                'providerName' => $this->providerName,
                'link' => $this->link,
                'pin' => $this->pin,
            ]);
    }
}
