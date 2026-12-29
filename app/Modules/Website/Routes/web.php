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
        Route::get('quote', [BookingController::class, 'quote'])->name('quote');
        Route::middleware('throttle:20,1,booking:')->group(function () { // 20 requests per minute per IP
            Route::post('start', [BookingController::class, 'start'])->name('start');
            Route::post('draft', [BookingController::class, 'storeDraft'])->name('draft');
            Route::post('visitor-information', [BookingController::class, 'storeVisitor'])->name('visitor-information.store');
            Route::post('summary', [BookingController::class, 'store'])->name('store');
        });
        Route::get('visitor-information', [BookingController::class, 'visitorInformation'])->name('visitor-information');
        Route::get('summary', [BookingController::class, 'summary'])->name('summary');
        Route::get('checkout', [BookingController::class, 'checkout'])->name('checkout');
        Route::get('confirmation/{token?}', [BookingController::class, 'confirmation'])
            ->where('token', '[A-Za-z0-9]{40}')
            ->middleware('throttle:30,1')
            ->name('confirmation');
    });

    Route::get('terms', [LegalController::class, 'terms'])->name('legal.terms');
    Route::get('privacy', [LegalController::class, 'privacy'])->name('legal.privacy');
});
