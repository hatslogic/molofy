<?php

use App\Modules\Booking\Http\Controllers\BookingActionController;
use App\Modules\Booking\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::middleware('permission:Bookings View')->group(function (): void {
        Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::post('bookings/filter', [BookingController::class, 'filter'])->name('bookings.filter');
        Route::post('bookings/export', [BookingController::class, 'export'])->name('bookings.export');
        Route::get('bookings/{booking}', [BookingController::class, 'show'])
            ->whereNumber('booking')
            ->name('bookings.show');
    });

    Route::middleware('permission:Bookings Edit')->prefix('bookings/{booking}')->whereNumber('booking')->group(function (): void {
        Route::put('contact', [BookingActionController::class, 'updateContact'])->name('bookings.contact.update');
        Route::post('move', [BookingActionController::class, 'move'])->name('bookings.move');
        Route::post('resend-confirmation', [BookingActionController::class, 'resendConfirmation'])
            ->middleware('throttle:5,1')
            ->name('bookings.resend-confirmation');
        Route::post('resend-operator', [BookingActionController::class, 'resendOperatorEmail'])
            ->middleware('throttle:5,1')
            ->name('bookings.resend-operator');
        Route::post('notes', [BookingActionController::class, 'storeNote'])->name('bookings.notes.store');
        Route::post('check-in/cancel', [BookingActionController::class, 'cancelCheckIn'])->name('bookings.check-in.cancel');
    });

    Route::middleware('permission:Bookings Cancel')->group(function (): void {
        Route::post('bookings/{booking}/cancel', [BookingActionController::class, 'cancel'])
            ->whereNumber('booking')
            ->name('bookings.cancel');
    });
});
