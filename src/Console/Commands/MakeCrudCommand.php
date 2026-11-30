<?php

namespace MenaEhab\InertiaToolkit\Console\Commands;

use MenaEhab\InertiaToolkit\Support\Crud\CrudColumn;
use MenaEhab\InertiaToolkit\Support\Crud\CrudContext;
use MenaEhab\InertiaToolkit\Support\Crud\Generators\BackendCrudGenerator;
use MenaEhab\InertiaToolkit\Support\Crud\Generators\FrontendCrudGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('make:crud {name? : The model name (e.g. Project or ProjectCategory)}
    {--columns= : Comma-separated columns (e.g. "name:string,amount:decimal:nullable,branch_id:foreignId")}
    {--a|all : Generate model, migration, factory, requests, controller, types, pages, and permissions}
    {--m|migration : Create a new migration file for the model}
    {--c|controller : Create a resource controller}
    {--r|requests : Create Store, Update, and Search FormRequests}
    {--f|factory : Create a model factory}
    {--t|types : Create a TypeScript interface definition}
    {--p|pages : Create React Inertia pages (index, create, edit, show) and form component}
    {--k|keywords : Register translation keys in lang/ar/keywords.php}
    {--permissions : Automatically register Spatie permissions in PermissionSeeder}
    {--force : Overwrite existing files}
')]
#[Description('Generate project-standard CRUD layers (Backend + React Inertia pages + columns)')]
class MakeCrudCommand extends Command
{
    public function __construct(
        protected BackendCrudGenerator $backend,
        protected FrontendCrudGenerator $frontend,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $nameInput = $this->argument('name') ?? $this->ask('What is the name of the model? (e.g. Project or ProjectCategory)');

        if (blank($nameInput)) {
            $this->error('Model name is required.');

            return self::FAILURE;
        }

        $columnsInput = $this->option('columns');
        if ($columnsInput === null) {
            $columnsInput = $this->ask(
                'Enter database columns (e.g. name:string,amount:decimal:nullable,branch_id:foreignId,is_active:boolean)',
                'name:string'
            );
        }

        $columns = CrudColumn::parseMany((string) $columnsInput);
        if ($columns === []) {
            $columns = [new CrudColumn('name', 'string')];
        }

        $ctx = new CrudContext((string) $nameInput, $columns);

        $isAll = (bool) $this->option('all');
        $force = (bool) $this->option('force');

        if (! $isAll && ! $this->hasAnySpecificOption()) {
            $choice = $this->choice(
                'How do you want to create the CRUD layers?',
                ['All (Backend + React Pages + Types + Permissions)', 'Interactive / Custom'],
                0
            );
            $isAll = str_starts_with($choice, 'All');
        }

        $needMigration = $isAll || $this->option('migration') || ($this->isInteractive() && $this->confirm('Create migration?', true));
        $needFactory = $isAll || $this->option('factory') || ($this->isInteractive() && $this->confirm('Create Model Factory?', true));
        $needRequests = $isAll || $this->option('requests') || ($this->isInteractive() && $this->confirm('Create FormRequests (Search, Store, Update)?', true));
        $needController = $isAll || $this->option('controller') || ($this->isInteractive() && $this->confirm('Create Resource Controller?', true));
        $needTypes = $isAll || $this->option('types') || ($this->isInteractive() && $this->confirm('Create TypeScript definition?', true));
        $needPages = $isAll || $this->option('pages') || ($this->isInteractive() && $this->confirm('Create React Inertia pages & form component?', true));
        $needKeywords = $isAll || $this->option('keywords') || ($this->isInteractive() && $this->confirm('Register translation keys in lang/ar/keywords.php?', true));
        $needPermissions = $isAll || $this->option('permissions') || ($this->isInteractive() && $this->confirm('Register permissions in PermissionSeeder?', true));

        $messages = [];
        $messages[] = $this->backend->generateModel($ctx, $force);

        if ($needMigration) {
            $messages[] = $this->backend->generateMigration($ctx, $force);
        }

        if ($needFactory) {
            $messages[] = $this->backend->generateFactory($ctx, $force);
        }

        if ($needRequests) {
            array_push($messages, ...$this->backend->generateFormRequests($ctx, $force));
        }

        if ($needController) {
            $messages[] = $this->backend->generateController($ctx, $force);
        }

        if ($needTypes) {
            $messages[] = $this->frontend->generateTypeScriptType($ctx, $force);
        }

        if ($needPages) {
            array_push($messages, ...$this->frontend->generatePagesAndForm($ctx, $force));
        }

        if ($needKeywords) {
            $messages[] = $this->frontend->registerKeywords($ctx);
        }

        if ($needPermissions) {
            $messages[] = $this->backend->registerPermissions($ctx);
        }

        foreach ($messages as $message) {
            if (str_starts_with($message, 'Skipped') || str_starts_with($message, 'Warning')) {
                $this->warn($message);
            } else {
                $this->info($message);
            }
        }

        $this->newLine();
        $this->info("Standard CRUD for [{$ctx->modelName}] scaffolded successfully!");
        $this->comment('Next steps:');
        $this->line("  1. Register route in routes/web.php: Route::resource('{$ctx->kebabPlural}', \\App\\Http\\Controllers\\{$ctx->modelName}Controller::class);");
        $this->line("  2. Add translation keys for [{$ctx->snakePlural}] and its columns in lang/ar/keywords.php");
        $this->line('  3. Run: php artisan migrate && php artisan wayfinder:generate');

        return self::SUCCESS;
    }

    protected function hasAnySpecificOption(): bool
    {
        return $this->option('migration')
            || $this->option('controller')
            || $this->option('requests')
            || $this->option('factory')
            || $this->option('types')
            || $this->option('pages')
            || $this->option('keywords')
            || $this->option('permissions');
    }

    protected function isInteractive(): bool
    {
        return ! $this->option('all') && ! $this->hasAnySpecificOption();
    }
}
