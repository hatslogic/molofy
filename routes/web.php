<?php

use App\Modules\Core\Http\Controllers\LocaleController;
use App\Modules\Provider\Http\Controllers\DashboardRedirectController;
use Illuminate\Support\Facades\Route;

Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardRedirectController::class)->name('dashboard');
});

require __DIR__.'/settings.php';
