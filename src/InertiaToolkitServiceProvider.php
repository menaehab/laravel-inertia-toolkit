<?php

namespace MenaEhab\InertiaToolkit;

use Illuminate\Support\ServiceProvider;
use MenaEhab\InertiaToolkit\Console\Commands\InstallToolkitCommand;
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

        $this->publishes([
            __DIR__.'/../resources/js/components' => resource_path('js/components'),
        ], 'inertia-toolkit-components');

        $this->publishes([
            __DIR__.'/../resources/js/hooks' => resource_path('js/hooks'),
        ], 'inertia-toolkit-hooks');

        $this->publishes([
            __DIR__.'/../resources/js/types' => resource_path('js/types'),
        ], 'inertia-toolkit-types');

        $this->publishes([
            __DIR__.'/../resources/css/app.css' => resource_path('css/app.css'),
        ], 'inertia-toolkit-theme');

        $this->publishes([
            __DIR__.'/../resources/js/layouts' => resource_path('js/layouts'),
            __DIR__.'/../resources/js/config/navigation.ts' => resource_path('js/config/navigation.ts'),
        ], 'inertia-toolkit-layout');

        $this->publishes([
            __DIR__.'/../resources/js/pages/dashboard.tsx' => resource_path('js/pages/dashboard.tsx'),
        ], 'inertia-toolkit-dashboard');

        $this->publishes([
            __DIR__.'/../resources/js/components' => resource_path('js/components'),
            __DIR__.'/../resources/js/hooks' => resource_path('js/hooks'),
            __DIR__.'/../resources/js/types' => resource_path('js/types'),
        ], 'inertia-toolkit-ui');

        $this->publishes([
            __DIR__.'/../resources/lang' => lang_path(),
        ], 'inertia-toolkit-lang');

        $this->commands([
            InstallToolkitCommand::class,
            MakeCrudCommand::class,
        ]);
    }
}
