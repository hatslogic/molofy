<?php

namespace App\Modules\Core\Providers;

use App\Modules\Core\Services\ModuleRouteService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Register application module services.
     */
    public function register(): void
    {
        $this->app->singleton(ModuleRouteService::class);
    }

    /**
     * Bootstrap application modules.
     */
    public function boot(): void
    {
        $modulesPath = app_path('Modules');

        if (! File::isDirectory($modulesPath)) {
            return;
        }

        foreach (File::directories($modulesPath) as $modulePath) {
            $migrationsPath = $modulePath.'/Database/Migrations';

            if (File::isDirectory($migrationsPath)) {
                $this->loadMigrationsFrom($migrationsPath);
            }

            $langPath = $modulePath.'/lang';

            if (File::isDirectory($langPath)) {
                $this->loadJsonTranslationsFrom($langPath);
            }
        }

        $this->app->booted(function () {
            $this->app
                ->make(ModuleRouteService::class)
                ->register();
        });
    }
}
