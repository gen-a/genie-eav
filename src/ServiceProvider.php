<?php

declare(strict_types=1);

namespace Genie\Eav;

use Illuminate\Support\ServiceProvider as LaravelServiceProvider;

class ServiceProvider extends LaravelServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/package.php',
            'eav'
        );
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadJsonTranslationsFrom(__DIR__ . '/../resources/lang');

        if (config('eav.enabled', true)) {
            $this->loadViewsFrom(__DIR__ . '/../resources/views', 'eav');
            $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
            $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/package.php'
                    => config_path('eav.php'),
            ], 'eav-config');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/eav'),
            ], 'eav-views');
        }
    }
}
