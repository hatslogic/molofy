<?php

use App\Modules\Provider\Http\Controllers\OperatorAuthController;
use App\Modules\Provider\Http\Controllers\OperatorPortalController;
use App\Modules\Provider\Http\Controllers\ProviderBoatController;
use App\Modules\Provider\Http\Controllers\ProviderController;
use Illuminate\Support\Facades\Route;

Route::prefix('scan/providers/{scanKey}')->where(['scanKey' => '[A-Za-z0-9_-]+'])->group(function (): void {
    Route::get('/', [OperatorAuthController::class, 'showLogin'])->name('operator.login');
    Route::post('/login', [OperatorAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('operator.login.submit');

    Route::middleware('operator')->group(function (): void {
        Route::post('/logout', [OperatorAuthController::class, 'logout'])->name('operator.logout');
        Route::get('/qr', [OperatorPortalController::class, 'scanner'])->name('operator.qr');
        Route::middleware('throttle:120,1,operator-check-in:')->group(function (): void { // 120 requests per minute per IP
            Route::post('/qr/lookup', [OperatorPortalController::class, 'find'])->name('operator.qr.lookup');
            Route::get('/qr/{bookingReference}', [OperatorPortalController::class, 'show'])
                ->where('bookingReference', '[A-Za-z0-9_-]+')
                ->name('operator.qr.show');
            Route::post('/check-in', [OperatorPortalController::class, 'allowIn'])->name('operator.check-in');
        });
        Route::get('/experiences', [OperatorPortalController::class, 'list'])->name('operator.experiences');
    });
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::middleware('permission:Providers View')->group(function (): void {
        Route::get('providers', [ProviderController::class, 'index'])->name('providers.index');
        Route::post('providers/filter', [ProviderController::class, 'filter'])->name('providers.filter');
        Route::get('providers/{provider}/boats/{boat}', [ProviderBoatController::class, 'show'])
            ->whereNumber(['provider', 'boat'])
            ->scopeBindings()
            ->name('providers.boats.show');
    });

    Route::middleware('permission:Providers Edit')->group(function (): void {
        Route::post('providers/{provider}/scan-access/regenerate', [ProviderController::class, 'regenerateScanAccess'])
            ->whereNumber('provider')
            ->name('providers.scan-access.regenerate');
    });

    Route::middleware('permission:Boats Edit')->group(function (): void {
        Route::put('providers/{provider}/boats/{boat}', [ProviderBoatController::class, 'update'])
            ->whereNumber(['provider', 'boat'])
            ->scopeBindings()
            ->name('providers.boats.update');
        Route::put('providers/{provider}/boats/{boat}/times', [ProviderBoatController::class, 'updateTimes'])
            ->whereNumber(['provider', 'boat'])
            ->scopeBindings()
            ->name('providers.boats.times.update');
        Route::put('providers/{provider}/boats/{boat}/base-prices', [ProviderBoatController::class, 'updateBasePrices'])
            ->whereNumber(['provider', 'boat'])
            ->scopeBindings()
            ->name('providers.boats.base-prices.update');
        Route::post('providers/{provider}/boats/{boat}/seasonal-prices', [ProviderBoatController::class, 'storeSeasonalPrices'])
            ->whereNumber(['provider', 'boat'])
            ->scopeBindings()
            ->name('providers.boats.seasonal-prices.store');
        Route::put('providers/{provider}/boats/{boat}/seasonal-prices/{month}', [ProviderBoatController::class, 'updateSeasonalPrices'])
            ->whereNumber(['provider', 'boat', 'month'])
            ->where('month', '[1-9]|1[0-2]')
            ->scopeBindings()
            ->name('providers.boats.seasonal-prices.update');
        Route::delete('providers/{provider}/boats/{boat}/seasonal-prices/{month}', [ProviderBoatController::class, 'destroySeasonalPrices'])
            ->whereNumber(['provider', 'boat', 'month'])
            ->where('month', '[1-9]|1[0-2]')
            ->scopeBindings()
            ->name('providers.boats.seasonal-prices.destroy');
    });
});
