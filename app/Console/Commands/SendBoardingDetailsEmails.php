<?php

namespace App\Console\Commands;

use App\Modules\Booking\Enums\BookingStatus;
use App\Modules\Booking\Models\BoatBooking;
use App\Modules\Booking\Services\BookingNotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Throwable;

#[Signature('bookings:send-boarding-details')]
#[Description('Send boarding details to guests whose bookings depart today')]
class SendBoardingDetailsEmails extends Command
{
    /**
     * Queue boarding details for confirmed bookings that have not received them yet.
     */
    public function handle(BookingNotificationService $notifications): int
    {
        $now = now();
        $endOfDay = $now->copy()->setTimezone(BookingNotificationService::BOARDING_TIMEZONE)->startOfDay()->addDay()->setTimezone(config('app.timezone'));

        BoatBooking::query()
            ->whereIn('booking_status', BookingStatus::confirmed())
            ->whereHas('departure', fn (Builder $query): Builder => $query
                ->where('status', '!=', 'cancelled')
                ->where('departure_at', '>', $now)
                ->where('departure_at', '<', $endOfDay))
            ->whereHas('contactDetail', fn (Builder $query): Builder => $query->where('email', '!=', ''))
            ->whereNotExists(function (QueryBuilder $query): void {
                $query->selectRaw('1')
                    ->from('boat_email_notifications')
                    ->whereRaw("boat_email_notifications.deduplication_key = 'boarding-details:' || boat_bookings.id || ':' || boat_bookings.departure_id");
            })
            ->with(['contactDetail', 'departure.experience', 'departure.boat'])
            ->chunkById(100, function ($bookings) use ($notifications): void {
                foreach ($bookings as $booking) {
                    try {
                        $notifications->sendBoardingDetails($booking);
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            });

        return self::SUCCESS;
    }
}
