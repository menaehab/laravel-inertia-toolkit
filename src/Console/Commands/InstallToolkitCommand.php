<?php

namespace MenaEhab\InertiaToolkit\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\multiselect;

#[Signature('inertia-toolkit:install {--force : Overwrite existing published files}')]
#[Description('Install and configure Laravel Inertia Toolkit resources and optional ecosystem packages')]
class InstallToolkitCommand extends Command
{
    /**
     * Optional ecosystem packages available for installation.
     *
     * @var array<string, string>
     */
    private const OPTIONAL_PACKAGES = [
        'spatie/laravel-permission' => 'Spatie Permission (Roles & Permissions)',
        'spatie/laravel-medialibrary' => 'Spatie Media Library (Media & File Uploads)',
        'spatie/laravel-sluggable' => 'Spatie Sluggable (Automatic Model Slugs)',
        'spatie/laravel-activitylog' => 'Spatie Activity Log (Model Audit Trail)',
        'maatwebsite/excel' => 'Maatwebsite Excel (Excel Import / Export)',
        'carlos-meneses/laravel-mpdf' => 'Laravel mPDF (PDF Generation with Arabic/RTL)',
    ];

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $this->components->info('Setting up Laravel Inertia Toolkit...');

        $this->publishToolkitAssets($force);

        $selectedPackages = $this->promptOptionalPackages();

        if ($selectedPackages !== []) {
            $this->installComposerPackages($selectedPackages);
        }

        $this->handlePermissionSetup($selectedPackages, $force);

        $this->components->info('Laravel Inertia Toolkit installation complete!');

        return self::SUCCESS;
    }

    protected function publishToolkitAssets(bool $force): void
    {
        $assets = multiselect(
            label: 'Which toolkit assets would you like to publish?',
            options: [
                'inertia-toolkit-config' => 'Config file (config/inertia-toolkit.php)',
                'inertia-toolkit-ui' => 'React UI Components & Hooks (resources/js/)',
                'inertia-toolkit-skills' => 'AI Agent Skills (.agents/skills/)',
            ],
            default: ['inertia-toolkit-config'],
        );

        foreach ($assets as $tag) {
            $this->call('vendor:publish', [
                '--tag' => $tag,
                '--force' => $force,
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function promptOptionalPackages(): array
    {
        $installed = $this->getInstalledPackages();
        $options = [];

        foreach (self::OPTIONAL_PACKAGES as $package => $label) {
            $suffix = in_array($package, $installed, true) ? ' [installed]' : '';
            $options[$package] = $label.$suffix;
        }

        $selected = multiselect(
            label: 'Select optional ecosystem packages to install via Composer:',
            options: $options,
            hint: 'Space to toggle, Enter to confirm (leave empty to skip)',
        );

        return array_values(array_filter(
            $selected,
            fn (string $package) => ! in_array($package, $installed, true)
        ));
    }

    /**
     * @param  array<int, string>  $packages
     */
    protected function installComposerPackages(array $packages): void
    {
        $this->components->info('Installing: '.implode(', ', $packages));

        $process = new Process(
            ['composer', 'require', ...$packages, '--no-interaction'],
            base_path(),
            timeout: 300
        );

        $process->run(function (string $type, string $buffer): void {
            $this->output->write($buffer);
        });

        if (! $process->isSuccessful()) {
            $this->components->error('Failed to install one or more Composer packages.');
        }
    }

    /**
     * @param  array<int, string>  $newlyInstalled
     */
    protected function handlePermissionSetup(array $newlyInstalled, bool $force): void
    {
        $hasPermission = in_array('spatie/laravel-permission', $newlyInstalled, true)
            || in_array('spatie/laravel-permission', $this->getInstalledPackages(), true);

        if (! $hasPermission) {
            return;
        }

        if (confirm('Spatie Permission detected. Publish PermissionSeeder and AdminSeeder?', true)) {
            $this->call('vendor:publish', [
                '--tag' => 'inertia-toolkit-seeders',
                '--force' => $force,
            ]);
        }

        if (in_array('spatie/laravel-permission', $newlyInstalled, true)
            && confirm('Publish Spatie Permission config and migrations now?', true)) {
            $this->call('vendor:publish', [
                '--provider' => 'Spatie\\Permission\\PermissionServiceProvider',
            ]);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function getInstalledPackages(): array
    {
        $composerPath = base_path('composer.json');
        if (! file_exists($composerPath)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($composerPath), true);
        if (! is_array($data)) {
            return [];
        }

        return array_keys($data['require'] ?? []);
    }
}
