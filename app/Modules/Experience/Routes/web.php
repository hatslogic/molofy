<?php

use App\Modules\Experience\Http\Controllers\DepartureController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::middleware('permission:Departures View')->group(function (): void {
        Route::get('departures', [DepartureController::class, 'index'])
            ->name('departures.index');
        Route::post('departures/filter', [DepartureController::class, 'filter'])
            ->name('departures.filter');
        Route::get('departures/{departure}', [DepartureController::class, 'show'])
            ->whereNumber('departure')
            ->name('departures.show');
        Route::post('departures/{departure}/bookings/filter', [DepartureController::class, 'filterBookings'])
            ->whereNumber('departure')
            ->name('departures.bookings.filter');
    });

    Route::middleware('permission:Departures Edit')->group(function (): void {
        Route::patch('departures/{departure}/seat-limit', [DepartureController::class, 'updateSeatLimit'])
            ->whereNumber('departure')
            ->name('departures.seat-limit.update');
        Route::post('departures/{departure}/close', [DepartureController::class, 'close'])
            ->whereNumber('departure')
            ->name('departures.close');
        Route::post('departures/{departure}/reopen', [DepartureController::class, 'reopen'])
            ->whereNumber('departure')
            ->name('departures.reopen');
    });
});
