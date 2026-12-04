<?php

namespace MenaEhab\InertiaToolkit\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use MenaEhab\InertiaToolkit\Support\ThemeGenerator;
use Symfony\Component\Process\Process;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\select;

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
        'laravel-lang/common' => 'Laravel Lang (Arabic & English Framework Translations)',
    ];

    /**
     * Vendor publish arguments for newly installed optional packages.
     *
     * @var array<string, array<int, string>>
     */
    private const PACKAGE_PUBLISH_ARGS = [
        'spatie/laravel-permission' => ['--provider=Spatie\\Permission\\PermissionServiceProvider'],
        'spatie/laravel-medialibrary' => ['--provider=Spatie\\MediaLibrary\\MediaLibraryServiceProvider'],
        'spatie/laravel-activitylog' => ['--provider=Spatie\\Activitylog\\ActivitylogServiceProvider'],
        'maatwebsite/excel' => ['--provider=Maatwebsite\\Excel\\ExcelServiceProvider', '--tag=config'],
        'carlos-meneses/laravel-mpdf' => ['--tag=mpdf-config'],
    ];

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        if (! $force) {
            $force = confirm('Overwrite existing published files?', true);
        }

        $this->components->info('Setting up Laravel Inertia Toolkit...');

        $this->publishToolkitAssets($force);

        $selectedPackages = $this->promptOptionalPackages();

        if ($selectedPackages !== [] && $this->installComposerPackages($selectedPackages)) {
            $this->publishInstalledPackageAssets($selectedPackages, $force);
        }

        $this->handlePermissionSetup($selectedPackages, $force);
        $this->handleLanguageSetup($selectedPackages, $force);

        $this->components->info('Laravel Inertia Toolkit installation complete!');

        return self::SUCCESS;
    }

    protected function publishToolkitAssets(bool $force): void
    {
        $assetOptions = [
            0 => 'Config file (config/inertia-toolkit.php)',
            1 => 'Base CSS theme & colors (resources/css/app.css)',
            2 => 'AppLayout, Sidebar & Navigation config (resources/js/layouts/)',
            3 => 'Starter Dashboard page (resources/js/pages/dashboard.tsx)',
            4 => 'React UI Components, Hooks & Types (resources/js/)',
            5 => 'AI Agent Skills (.agents/skills/)',
        ];

        $tagMap = [
            0 => 'inertia-toolkit-config',
            1 => 'inertia-toolkit-theme',
            2 => 'inertia-toolkit-layout',
            3 => 'inertia-toolkit-dashboard',
            4 => 'inertia-toolkit-ui',
            5 => 'inertia-toolkit-skills',
        ];

        $selected = multiselect(
            label: 'Which toolkit assets would you like to publish?',
            options: $assetOptions,
            default: array_keys($assetOptions),
        );

        foreach ($selected as $key) {
            $tag = $tagMap[$key] ?? $key;

            if ($tag === 'inertia-toolkit-theme') {
                $this->handleThemeSetup($force);

                continue;
            }

            if ($tag === 'inertia-toolkit-ui' && $force) {
                $this->cleanExistingComponents();
            }

            $this->call('vendor:publish', [
                '--tag' => $tag,
                '--force' => $force,
            ]);
        }
    }

    protected function cleanExistingComponents(): void
    {
        $componentsPath = resource_path('js/components');

        if (! is_dir($componentsPath)) {
            return;
        }

        foreach (File::files($componentsPath) as $file) {
            File::delete($file->getPathname());
        }

        foreach (File::directories($componentsPath) as $directory) {
            if (basename($directory) === 'ui') {
                continue;
            }

            File::deleteDirectory($directory);
        }

        $this->components->info('Cleaned existing files in resources/js/components (preserved ui/).');
    }

    protected function handleThemeSetup(bool $force): void
    {
        $target = resource_path('css/app.css');

        if (file_exists($target) && ! $force && ! confirm('resources/css/app.css already exists. Overwrite with a toolkit theme?', false)) {
            $this->components->warn('Skipped: resources/css/app.css');

            return;
        }

        $presetOptions = [];
        foreach (ThemeGenerator::PRESETS as $key => $info) {
            $presetOptions[$key] = $info['label'];
        }

        $preset = select(
            label: 'Choose a color theme preset:',
            options: $presetOptions,
            default: 'violet',
        );

        $mode = select(
            label: 'Which appearance mode(s) do you want?',
            options: [
                'both' => 'Both Light & Dark mode',
                'light' => 'Light mode only',
                'dark' => 'Dark mode only',
            ],
            default: 'both',
        );

        $dir = dirname($target);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($target, ThemeGenerator::generate($preset, $mode));
        $this->components->info("Generated resources/css/app.css with [{$preset}] theme ({$mode} mode).");
    }

    /**
     * @return array<int, string>
     */
    protected function promptOptionalPackages(): array
    {
        $installed = $this->getInstalledPackages();
        $options = [];
        $packageMap = [];
        $index = 1;

        foreach (self::OPTIONAL_PACKAGES as $package => $label) {
            $suffix = in_array($package, $installed, true) ? ' [installed]' : '';
            $options[$index] = $label.$suffix;
            $packageMap[$index] = $package;
            $index++;
        }

        $selected = multiselect(
            label: 'Select optional ecosystem packages to install via Composer:',
            options: $options,
            default: array_keys($options),
            hint: 'Space to toggle, Enter to confirm',
        );

        $selectedPackages = array_map(
            fn (int|string $key): string => $packageMap[$key] ?? (string) $key,
            $selected
        );

        return array_values(array_filter(
            $selectedPackages,
            fn (string $package): bool => ! in_array($package, $installed, true)
        ));
    }

    /**
     * @param  array<int, string>  $packages
     */
    protected function installComposerPackages(array $packages): bool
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

            return false;
        }

        return true;
    }

    /**
     * Publish config and migration files for newly installed packages in a fresh
     * Artisan subprocess so their newly discovered service providers are loaded.
     *
     * @param  array<int, string>  $newlyInstalled
     */
    protected function publishInstalledPackageAssets(array $newlyInstalled, bool $force): void
    {
        $publishable = array_values(array_filter(
            $newlyInstalled,
            fn (string $package): bool => array_key_exists($package, self::PACKAGE_PUBLISH_ARGS)
        ));

        if ($publishable === []) {
            return;
        }

        foreach ($publishable as $package) {
            $this->components->info("Publishing assets for {$package}...");

            $args = ['vendor:publish', ...self::PACKAGE_PUBLISH_ARGS[$package], '--no-interaction'];

            if ($force) {
                $args[] = '--force';
            }

            if (! $this->runArtisanSubprocess($args)) {
                $this->components->warn("Could not publish assets for {$package}.");
            }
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
    }

    /**
     * @param  array<int, string>  $newlyInstalled
     */
    protected function handleLanguageSetup(array $newlyInstalled, bool $force): void
    {
        $installed = $this->getInstalledPackages();
        $hasLaravelLang = in_array('laravel-lang/common', $newlyInstalled, true)
            || in_array('laravel-lang/common', $installed, true);

        $choice = select(
            label: 'Which language(s) would you like to configure?',
            options: [
                'ar' => 'Arabic only (ar)',
                'en' => 'English only (en)',
                'both' => 'Both Arabic & English (ar + en)',
                'skip' => 'Skip language setup',
            ],
            default: 'both',
        );

        if ($choice === 'skip') {
            return;
        }

        $locales = $choice === 'both' ? ['ar', 'en'] : [$choice];

        if ($hasLaravelLang) {
            foreach ($locales as $locale) {
                $this->components->info("Adding Laravel Lang locale: {$locale}");
                $this->runArtisanSubprocess(['lang:add', $locale, '--no-interaction']);
            }
        }

        $prefix = (string) (config('inertia-toolkit.translation_prefix') ?: 'keywords');

        $this->createKeywordsFiles($locales, $prefix, $force);
    }

    /**
     * @param  array<int, string>  $locales
     */
    protected function createKeywordsFiles(array $locales, string $prefix, bool $force): void
    {
        foreach ($locales as $locale) {
            $source = __DIR__."/../../../resources/lang/{$locale}/keywords.php";
            $target = lang_path("{$locale}/{$prefix}.php");

            if (! file_exists($source)) {
                $this->components->warn("Missing starter translation stub: resources/lang/{$locale}/keywords.php");

                continue;
            }

            if (file_exists($target) && ! $force) {
                $this->components->warn("Skipped (already exists): lang/{$locale}/{$prefix}.php");

                continue;
            }

            $dir = dirname($target);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            if (! copy($source, $target)) {
                $this->components->error("Failed to create: lang/{$locale}/{$prefix}.php");

                continue;
            }

            $this->components->info("Created: lang/{$locale}/{$prefix}.php");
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

    /**
     * @param  array<int, string>  $arguments
     */
    protected function runArtisanSubprocess(array $arguments, int $timeout = 120): bool
    {
        $process = new Process(
            [PHP_BINARY, 'artisan', ...$arguments],
            base_path(),
            timeout: $timeout
        );

        $process->run(function (string $type, string $buffer): void {
            $this->output->write($buffer);
        });

        return $process->isSuccessful();
    }
}
