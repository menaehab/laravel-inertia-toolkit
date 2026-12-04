<?php

namespace MenaEhab\InertiaToolkit\Console\Commands;

use MenaEhab\InertiaToolkit\Support\Crud\CrudColumn;
use MenaEhab\InertiaToolkit\Support\Crud\CrudContext;
use MenaEhab\InertiaToolkit\Support\Crud\Generators\BackendCrudGenerator;
use MenaEhab\InertiaToolkit\Support\Crud\Generators\FrontendCrudGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\select;

#[Signature('make:crud {name? : The model name (e.g. Project or ProjectCategory)}
    {--columns= : Comma-separated columns (e.g. "name:string,amount:decimal:nullable,branch_id:foreignId")}
    {--a|all : Generate model, migration, factory, requests, controller, types, pages, and permissions}
    {--api : Generate API controller and JsonResource instead of Inertia pages}
    {--resource : Generate an API JsonResource class}
    {--methods= : Comma-separated controller methods to generate (index,create,store,show,edit,update,destroy)}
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
        $mode = $this->resolveMode();
        $includeWeb = in_array($mode, ['web', 'both'], true);
        $includeApi = in_array($mode, ['api', 'both'], true);

        if (! $isAll && ! $this->hasAnySpecificOption()) {
            $choice = $this->choice(
                'How do you want to create the CRUD layers?',
                ['All', 'Interactive / Custom'],
                0
            );
            $isAll = $choice === 'All';
        }

        $methods = $this->resolveMethods($includeWeb, $includeApi);

        $needMigration = $isAll || $this->option('migration') || ($this->isInteractive() && $this->confirm('Create migration?', true));
        $needFactory = $isAll || $this->option('factory') || ($this->isInteractive() && $this->confirm('Create Model Factory?', true));
        $needRequests = $isAll || $this->option('requests') || ($this->isInteractive() && $this->confirm('Create FormRequests (Search, Store, Update)?', true));
        $needController = $isAll || $this->option('controller') || ($this->isInteractive() && $this->confirm('Create Controller?', true));
        $needResource = $includeApi
            ? ($isAll || $this->option('resource') || $this->option('api') || ($this->isInteractive() && $this->confirm('Create API JsonResource?', true)))
            : ($this->option('resource') || ($this->isInteractive() && $this->confirm('Create API JsonResource?', false)));
        $needTypes = $includeWeb && ($isAll || $this->option('types') || ($this->isInteractive() && $this->confirm('Create TypeScript definition?', true)));
        $needPages = $includeWeb && ($isAll || $this->option('pages') || ($this->isInteractive() && $this->confirm('Create React Inertia pages & form component?', true)));
        $needKeywords = $includeWeb && ($isAll || $this->option('keywords') || ($this->isInteractive() && $this->confirm('Register translation keys in lang/ar/keywords.php?', true)));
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
            array_push($messages, ...$this->backend->generateFormRequests($ctx, $force, $methods));
        }

        if ($needResource) {
            $messages[] = $this->backend->generateResource($ctx, $force);
        }

        if ($needController) {
            if ($includeWeb) {
                $messages[] = $this->backend->generateController($ctx, $force, $methods);
            }

            if ($includeApi) {
                $messages[] = $this->backend->generateApiController($ctx, $force, $methods);
            }
        }

        if ($needTypes) {
            $messages[] = $this->frontend->generateTypeScriptType($ctx, $force);
        }

        if ($needPages) {
            array_push($messages, ...$this->frontend->generatePagesAndForm($ctx, $force, $methods));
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
        $step = 1;
        if ($includeWeb) {
            $this->line("  {$step}. Register web route in routes/web.php: Route::resource('{$ctx->kebabPlural}', \\App\\Http\\Controllers\\{$ctx->modelName}Controller::class);");
            $step++;
        }
        if ($includeApi) {
            $this->line("  {$step}. Register API route in routes/api.php: Route::apiResource('{$ctx->kebabPlural}', \\App\\Http\\Controllers\\Api\\{$ctx->modelName}Controller::class);");
            $step++;
        }
        if ($includeWeb) {
            $this->line("  {$step}. Add translation keys for [{$ctx->snakePlural}] and its columns in lang/ar/keywords.php");
            $step++;
        }
        $this->line("  {$step}. Run: php artisan migrate".($includeWeb ? ' && php artisan wayfinder:generate' : ''));

        return self::SUCCESS;
    }

    protected function resolveMode(): string
    {
        if ($this->option('api')) {
            return 'api';
        }

        if ($this->option('all') || $this->hasAnySpecificOption()) {
            return 'web';
        }

        return select(
            label: 'Which stack are you generating CRUD for?',
            options: [
                'web' => 'Web (Inertia + React Pages)',
                'api' => 'API (JsonResource + API Controller)',
                'both' => 'Both (Web + API)',
            ],
            default: 'web',
        );
    }

    /**
     * @return array<int, string>
     */
    protected function resolveMethods(bool $includeWeb, bool $includeApi): array
    {
        $available = $includeWeb
            ? ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']
            : ['index', 'store', 'show', 'update', 'destroy'];

        $methodsOption = $this->option('methods');
        if ($methodsOption !== null) {
            $parsed = array_values(array_filter(
                array_map('trim', explode(',', (string) $methodsOption)),
                fn (string $m): bool => in_array($m, $available, true)
            ));

            return $parsed !== [] ? $parsed : $available;
        }

        if ($this->option('all') || $this->hasAnySpecificOption()) {
            return $available;
        }

        $options = [];
        $methodMap = [];
        foreach ($available as $i => $method) {
            $num = $i + 1;
            $options[$num] = $method;
            $methodMap[$num] = $method;
        }

        $selected = multiselect(
            label: 'Which controller functions should be generated?',
            options: $options,
            default: array_keys($options),
            hint: 'Space to toggle, Enter to confirm',
        );

        $chosen = array_values(array_filter(array_map(
            fn (int|string $key): ?string => $methodMap[$key] ?? (in_array((string) $key, $available, true) ? (string) $key : null),
            $selected
        )));

        return $chosen !== [] ? $chosen : $available;
    }

    protected function hasAnySpecificOption(): bool
    {
        return $this->option('migration')
            || $this->option('controller')
            || $this->option('requests')
            || $this->option('factory')
            || $this->option('resource')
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
