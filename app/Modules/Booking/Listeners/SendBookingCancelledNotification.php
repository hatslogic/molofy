<?php

namespace App\Modules\Booking\Listeners;

use App\Modules\Booking\Events\BookingCancelled;
use App\Modules\Booking\Services\BookingNotificationService;

/**
 * Email the guest after a booking is cancelled.
 */
class SendBookingCancelledNotification
{
    /**
     * Create a new listener instance.
     */
    public function __construct(
        private BookingNotificationService $notifications,
    ) {}

    /**
     * Send the cancellation email for the cancelled booking.
     */
    public function handle(BookingCancelled $event): void
    {
        $this->notifications->sendCancellation($event->booking);
    }
}
