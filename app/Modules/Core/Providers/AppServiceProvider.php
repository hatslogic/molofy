<?php

namespace App\Modules\Core\Providers;

use Illuminate\Database\Eloquent\Model;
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

    /**
     * Report attributes missing from $fillable instead of dropping them silently.
     */
    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
    }
}
