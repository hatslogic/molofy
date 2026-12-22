<?php

use App\Modules\Website\Http\Controllers\BoatController;
use App\Modules\Website\Http\Controllers\BookingController;
use App\Modules\Website\Http\Controllers\HomeController;
use App\Modules\Website\Http\Controllers\LegalController;
use App\Modules\Website\Http\Controllers\PageController;
use App\Modules\Website\Http\Middleware\UseWebsiteRootView;
use Illuminate\Support\Facades\Route;

Route::middleware(UseWebsiteRootView::class)->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');

    Route::get('boats', [BoatController::class, 'index'])->name('boats.index');
    Route::get('boats/{slug}', [BoatController::class, 'show'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('boats.show');

    Route::get('about', [PageController::class, 'about'])->name('about');
    Route::get('gallery', [PageController::class, 'gallery'])->name('gallery');
    Route::get('contact', [PageController::class, 'contact'])->name('contact');

    Route::prefix('booking')->name('booking.')->group(function () {
        Route::get('/', [BookingController::class, 'create'])->name('create');
        Route::post('start', [BookingController::class, 'start'])
            ->middleware('throttle:booking')
            ->name('start');
        Route::post('draft', [BookingController::class, 'storeDraft'])
            ->middleware('throttle:booking')
            ->name('draft');
        Route::get('visitor-information', [BookingController::class, 'visitorInformation'])->name('visitor-information');
        Route::post('visitor-information', [BookingController::class, 'storeVisitor'])
            ->middleware('throttle:booking')
            ->name('visitor-information.store');
        Route::get('summary', [BookingController::class, 'summary'])->name('summary');
        Route::post('summary', [BookingController::class, 'store'])
            ->middleware('throttle:booking')
            ->name('store');
        Route::get('checkout', [BookingController::class, 'checkout'])->name('checkout');
        Route::get('confirmation', [BookingController::class, 'confirmation'])->name('confirmation');
    });

    Route::get('terms', [LegalController::class, 'terms'])->name('legal.terms');
    Route::get('privacy', [LegalController::class, 'privacy'])->name('legal.privacy');
});
