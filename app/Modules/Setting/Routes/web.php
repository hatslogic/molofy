<?php

use App\Modules\Setting\Http\Controllers\BoatBookingLockSettingController;
use App\Modules\Setting\Http\Controllers\BoatCancellationSettingController;
use App\Modules\Setting\Http\Controllers\BoatDepositSettingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::middleware('permission:Settings View')->group(function (): void {
        Route::get('deposit-settings', [BoatDepositSettingController::class, 'edit'])
            ->name('deposit-settings.edit');

        Route::get('cancellation-settings', [BoatCancellationSettingController::class, 'edit'])
            ->name('cancellation-settings.edit');

        Route::get('booking-lock-settings', [BoatBookingLockSettingController::class, 'edit'])
            ->name('booking-lock-settings.edit');
    });

    Route::middleware('permission:Settings Edit')->group(function (): void {
        Route::put('deposit-settings', [BoatDepositSettingController::class, 'update'])
            ->name('deposit-settings.update');

        Route::put('cancellation-settings', [BoatCancellationSettingController::class, 'update'])
            ->name('cancellation-settings.update');

        Route::put('booking-lock-settings', [BoatBookingLockSettingController::class, 'update'])
            ->name('booking-lock-settings.update');
    });

});
