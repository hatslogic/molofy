<?php

use App\Modules\Booking\Services\BookingNotificationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('experience:seed-monthly-seasons')
    ->yearlyOn(1, 1, '00:05');

Schedule::command('bookings:send-boarding-details')
    ->dailyAt('00:00')
    ->timezone(BookingNotificationService::BOARDING_TIMEZONE)
    ->withoutOverlapping(10);
