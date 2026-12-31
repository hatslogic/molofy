<?php

use App\Modules\Dashboard\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('permission:Bookings View')->group(function (): void {
        Route::post('dashboard/filter', [DashboardController::class, 'filter'])->name('dashboard.filter');
        Route::post('dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');
    });
});
