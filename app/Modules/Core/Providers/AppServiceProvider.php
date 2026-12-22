<?php

namespace App\Modules\Core\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Service provider for the Core module.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register any core bindings here.
    }

    public function boot(): void
    {
        RateLimiter::for('booking', fn (Request $request): array => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perHour(30)->by($request->ip()),
        ]);
    }
}
