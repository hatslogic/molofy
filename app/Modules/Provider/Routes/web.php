<?php

use App\Modules\Provider\Http\Controllers\ProviderBoatController;
use App\Modules\Provider\Http\Controllers\ProviderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::middleware('permission:Providers View')->group(function (): void {
        Route::get('providers', [ProviderController::class, 'index'])->name('providers.index');
        Route::post('providers/filter', [ProviderController::class, 'filter'])->name('providers.filter');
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
    });
});
