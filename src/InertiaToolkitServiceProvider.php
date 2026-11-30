<?php

namespace MenaEhab\InertiaToolkit;

use Illuminate\Support\ServiceProvider;
use MenaEhab\InertiaToolkit\Console\Commands\MakeCrudCommand;

class InertiaToolkitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/inertia-toolkit.php',
            'inertia-toolkit'
        );
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/inertia-toolkit.php' => config_path('inertia-toolkit.php'),
        ], 'inertia-toolkit-config');

        $this->publishes([
            __DIR__.'/../database/seeders' => database_path('seeders'),
        ], 'inertia-toolkit-seeders');

        $this->publishes([
            __DIR__.'/../.agents/skills' => base_path('.agents/skills'),
        ], 'inertia-toolkit-skills');

        $this->commands([
            MakeCrudCommand::class,
        ]);
    }
}
