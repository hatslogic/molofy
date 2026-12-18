<?php

use App\Modules\Experience\Http\Controllers\DepartureController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'permission:Departures View'])->group(function (): void {
    Route::get('departures', [DepartureController::class, 'index'])
        ->name('departures.index');
    Route::get('departures/{departure}', [DepartureController::class, 'show'])
        ->whereNumber('departure')
        ->name('departures.show');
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
