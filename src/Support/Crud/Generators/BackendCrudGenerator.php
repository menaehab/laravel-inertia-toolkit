<?php

namespace MenaEhab\InertiaToolkit\Support\Crud\Generators;

use MenaEhab\InertiaToolkit\Support\Crud\CrudColumn;
use MenaEhab\InertiaToolkit\Support\Crud\CrudContext;
use Illuminate\Filesystem\Filesystem;

class BackendCrudGenerator
{
    public function __construct(
        protected Filesystem $files
    ) {}

    public function generateModel(CrudContext $ctx, bool $force = false): string
    {
        $path = app_path("Models/{$ctx->modelName}.php");

        if ($this->files->exists($path) && ! $force) {
            return "Skipped (exists): app/Models/{$ctx->modelName}.php";
        }

        $fillableLines = array_map(
            fn (CrudColumn $col) => "    '{$col->name}',",
            $ctx->columns
        );
        $fillableBlock = implode("\n", $fillableLines);

        $castLines = array_values(array_filter(array_map(
            fn (CrudColumn $col) => $col->toCastEntry(),
            $ctx->columns
        )));
        $castsBlock = $castLines !== []
            ? implode("\n", array_map(fn (string $line) => "            {$line}", $castLines))
            : '            //';

        $foreignKeys = $ctx->foreignKeyColumns();
        $belongsToImport = $foreignKeys !== []
            ? "use Illuminate\Database\Eloquent\Relations\BelongsTo;\n"
            : '';

        $relationsBlock = '';
        foreach ($foreignKeys as $fk) {
            $relationName = $fk->relationName();
            $relatedModel = $fk->relatedModelName();
            $relationsBlock .= <<<PHP

    public function {$relationName}(): BelongsTo
    {
        return \$this->belongsTo({$relatedModel}::class);
    }
PHP;
        }

        $content = <<<PHP
<?php

namespace App\Models;

use MenaEhab\InertiaToolkit\Concerns\Filterable;
use MenaEhab\InertiaToolkit\Concerns\HasActivityLog;
use MenaEhab\InertiaToolkit\Concerns\Searchable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
{$belongsToImport}
#[Fillable([
{$fillableBlock}
])]
class {$ctx->modelName} extends Model
{
    use Filterable, HasActivityLog, HasFactory, Searchable;

    protected function casts(): array
    {
        return [
{$castsBlock}
        ];
    }{$relationsBlock}
}

PHP;

        $this->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $content);

        return "Created: app/Models/{$ctx->modelName}.php";
    }

    public function generateMigration(CrudContext $ctx, bool $force = false): string
    {
        $existing = glob(database_path("migrations/*_create_{$ctx->snakePlural}_table.php"));

        if (! empty($existing) && ! $force) {
            return "Skipped (exists): database/migrations/*_create_{$ctx->snakePlural}_table.php";
        }

        if (! empty($existing) && $force) {
            foreach ($existing as $file) {
                $this->files->delete($file);
            }
        }

        $timestamp = now()->format('Y_m_d_His');
        $filename = "{$timestamp}_create_{$ctx->snakePlural}_table.php";
        $path = database_path("migrations/{$filename}");

        $columnLines = array_map(
            fn (CrudColumn $col) => '            '.$col->toMigrationLine(),
            $ctx->columns
        );
        $columnsBlock = implode("\n", $columnLines);

        $content = <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('{$ctx->snakePlural}', function (Blueprint \$table) {
            \$table->id();
{$columnsBlock}
            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('{$ctx->snakePlural}');
    }
};

PHP;

        $this->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $content);

        return "Created: database/migrations/{$filename}";
    }

    public function generateFactory(CrudContext $ctx, bool $force = false): string
    {
        $path = database_path("factories/{$ctx->modelName}Factory.php");

        if ($this->files->exists($path) && ! $force) {
            return "Skipped (exists): database/factories/{$ctx->modelName}Factory.php";
        }

        $definitionLines = array_map(
            fn (CrudColumn $col) => '            '.$col->toFactoryLine(),
            $ctx->columns
        );
        $definitionBlock = implode("\n", $definitionLines);

        $content = <<<PHP
<?php

namespace Database\Factories;

use App\Models\\{$ctx->modelName};
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<{$ctx->modelName}>
 */
class {$ctx->modelName}Factory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
{$definitionBlock}
        ];
    }
}

PHP;

        $this->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $content);

        return "Created: database/factories/{$ctx->modelName}Factory.php";
    }

    /**
     * @param  array<int, string>|null  $methods
     * @return array<int, string>
     */
    public function generateFormRequests(CrudContext $ctx, bool $force = false, ?array $methods = null): array
    {
        $allowed = $methods ?? ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'];
        $dir = app_path("Http/Requests/{$ctx->pluralModel}");
        $this->ensureDirectoryExists($dir);

        $results = [];

        if (in_array('index', $allowed, true)) {
            $searchPath = "{$dir}/Search{$ctx->modelName}Request.php";
            if (! $this->files->exists($searchPath) || $force) {
                $this->files->put($searchPath, $this->buildSearchRequestContent($ctx));
                $results[] = "Created: app/Http/Requests/{$ctx->pluralModel}/Search{$ctx->modelName}Request.php";
            } else {
                $results[] = "Skipped (exists): app/Http/Requests/{$ctx->pluralModel}/Search{$ctx->modelName}Request.php";
            }
        }

        $writeMap = [
            'store' => 'Store',
            'update' => 'Update',
        ];

        foreach ($writeMap as $method => $type) {
            if (! in_array($method, $allowed, true)) {
                continue;
            }

            $path = "{$dir}/{$type}{$ctx->modelName}Request.php";
            if (! $this->files->exists($path) || $force) {
                $this->files->put($path, $this->buildWriteRequestContent($ctx, $type));
                $results[] = "Created: app/Http/Requests/{$ctx->pluralModel}/{$type}{$ctx->modelName}Request.php";
            } else {
                $results[] = "Skipped (exists): app/Http/Requests/{$ctx->pluralModel}/{$type}{$ctx->modelName}Request.php";
            }
        }

        return $results;
    }

    public function generateResource(CrudContext $ctx, bool $force = false): string
    {
        $path = app_path("Http/Resources/{$ctx->modelName}Resource.php");

        if ($this->files->exists($path) && ! $force) {
            return "Skipped (exists): app/Http/Resources/{$ctx->modelName}Resource.php";
        }

        $fieldLines = ["            'id' => \$this->id,"];

        foreach ($ctx->columns as $col) {
            $fieldLines[] = "            '{$col->name}' => \$this->{$col->name},";
        }

        foreach ($ctx->foreignKeyColumns() as $fk) {
            $relationName = $fk->relationName();
            $fieldLines[] = "            '{$relationName}' => \$this->whenLoaded('{$relationName}'),";
        }

        $fieldLines[] = "            'created_at' => \$this->created_at?->toISOString(),";
        $fieldLines[] = "            'updated_at' => \$this->updated_at?->toISOString(),";

        $fieldsBlock = implode("\n", $fieldLines);

        $content = <<<PHP
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class {$ctx->modelName}Resource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request \$request): array
    {
        return [
{$fieldsBlock}
        ];
    }
}

PHP;

        $this->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $content);

        return "Created: app/Http/Resources/{$ctx->modelName}Resource.php";
    }

    /**
     * @param  array<int, string>|null  $methods
     */
    public function generateController(CrudContext $ctx, bool $force = false, ?array $methods = null): string
    {
        $path = app_path("Http/Controllers/{$ctx->modelName}Controller.php");

        if ($this->files->exists($path) && ! $force) {
            return "Skipped (exists): app/Http/Controllers/{$ctx->modelName}Controller.php";
        }

        $allowed = $methods ?? ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'];
        $displayCol = $ctx->displayColumn();
        $relations = array_map(fn (CrudColumn $col) => "'{$col->relationName()}'", $ctx->foreignKeyColumns());
        $withChain = $relations !== []
            ? "\n            ->with([".implode(', ', $relations).'])'
            : '';
        $showLoad = $relations !== []
            ? "\n        \${$ctx->camelSingular}->load([".implode(', ', $relations)."]);\n"
            : '';

        $imports = $this->buildWebControllerImports($ctx, $allowed);
        $middlewares = $this->buildPermissionMiddlewares($ctx, $allowed);
        $methodBlocks = [];

        if (in_array('index', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function index(Search{$ctx->modelName}Request \$request): Response
    {
        \$validated = \$request->validated();

        \${$ctx->camelPlural} = {$ctx->modelName}::query(){$withChain}
            ->search(\$validated['search'] ?? '', '{$displayCol}')
            ->latest()
            ->paginate(\$validated['per_page'] ?? 10)
            ->withQueryString();

        return Inertia::render('{$ctx->kebabPlural}/index', [
            '{$ctx->camelPlural}' => \${$ctx->camelPlural},
            'filters' => [
                'search' => \$validated['search'] ?? null,
                'per_page' => \$validated['per_page'] ?? 10,
            ],
        ]);
    }
PHP;
        }

        if (in_array('create', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function create(): Response
    {
        return Inertia::render('{$ctx->kebabPlural}/create');
    }
PHP;
        }

        if (in_array('store', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function store(Store{$ctx->modelName}Request \$request): RedirectResponse
    {
        {$ctx->modelName}::create(\$request->validated());

        return redirect()->route('{$ctx->kebabPlural}.index')
            ->with('success', \$this->createdMessage('{$ctx->snakeSingular}'));
    }
PHP;
        }

        if (in_array('show', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function show({$ctx->modelName} \${$ctx->camelSingular}): Response
    {{$showLoad}
        return Inertia::render('{$ctx->kebabPlural}/show', [
            '{$ctx->camelSingular}' => \${$ctx->camelSingular},
        ]);
    }
PHP;
        }

        if (in_array('edit', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function edit({$ctx->modelName} \${$ctx->camelSingular}): Response
    {
        return Inertia::render('{$ctx->kebabPlural}/edit', [
            '{$ctx->camelSingular}' => \${$ctx->camelSingular},
        ]);
    }
PHP;
        }

        if (in_array('update', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function update(Update{$ctx->modelName}Request \$request, {$ctx->modelName} \${$ctx->camelSingular}): RedirectResponse
    {
        \${$ctx->camelSingular}->update(\$request->validated());

        return redirect()->route('{$ctx->kebabPlural}.index')
            ->with('success', \$this->updatedMessage('{$ctx->snakeSingular}'));
    }
PHP;
        }

        if (in_array('destroy', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function destroy({$ctx->modelName} \${$ctx->camelSingular}): RedirectResponse
    {
        \${$ctx->camelSingular}->delete();

        return redirect()->route('{$ctx->kebabPlural}.index')
            ->with('success', \$this->deletedMessage('{$ctx->snakeSingular}'));
    }
PHP;
        }

        $body = implode("\n\n", $methodBlocks);

        $content = <<<PHP
<?php

namespace App\Http\Controllers;

{$imports}

{$middlewares}class {$ctx->modelName}Controller extends Controller
{
{$body}
}

PHP;

        $this->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $content);

        return "Created: app/Http/Controllers/{$ctx->modelName}Controller.php";
    }

    /**
     * @param  array<int, string>|null  $methods
     */
    public function generateApiController(CrudContext $ctx, bool $force = false, ?array $methods = null): string
    {
        $path = app_path("Http/Controllers/Api/{$ctx->modelName}Controller.php");

        if ($this->files->exists($path) && ! $force) {
            return "Skipped (exists): app/Http/Controllers/Api/{$ctx->modelName}Controller.php";
        }

        $allowed = array_values(array_intersect(
            $methods ?? ['index', 'store', 'show', 'update', 'destroy'],
            ['index', 'store', 'show', 'update', 'destroy']
        ));

        $displayCol = $ctx->displayColumn();
        $relations = array_map(fn (CrudColumn $col) => "'{$col->relationName()}'", $ctx->foreignKeyColumns());
        $withChain = $relations !== []
            ? "\n            ->with([".implode(', ', $relations).'])'
            : '';
        $showLoad = $relations !== []
            ? "\n        \${$ctx->camelSingular}->load([".implode(', ', $relations)."]);\n"
            : '';

        $imports = $this->buildApiControllerImports($ctx, $allowed);
        $middlewares = $this->buildPermissionMiddlewares($ctx, $allowed);
        $methodBlocks = [];

        if (in_array('index', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function index(Search{$ctx->modelName}Request \$request): AnonymousResourceCollection
    {
        \$validated = \$request->validated();

        \${$ctx->camelPlural} = {$ctx->modelName}::query(){$withChain}
            ->search(\$validated['search'] ?? '', '{$displayCol}')
            ->latest()
            ->paginate(\$validated['per_page'] ?? 10);

        return {$ctx->modelName}Resource::collection(\${$ctx->camelPlural});
    }
PHP;
        }

        if (in_array('store', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function store(Store{$ctx->modelName}Request \$request): JsonResponse
    {
        \${$ctx->camelSingular} = {$ctx->modelName}::create(\$request->validated());

        return (new {$ctx->modelName}Resource(\${$ctx->camelSingular}))
            ->response()
            ->setStatusCode(201);
    }
PHP;
        }

        if (in_array('show', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function show({$ctx->modelName} \${$ctx->camelSingular}): {$ctx->modelName}Resource
    {{$showLoad}
        return new {$ctx->modelName}Resource(\${$ctx->camelSingular});
    }
PHP;
        }

        if (in_array('update', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function update(Update{$ctx->modelName}Request \$request, {$ctx->modelName} \${$ctx->camelSingular}): {$ctx->modelName}Resource
    {
        \${$ctx->camelSingular}->update(\$request->validated());

        return new {$ctx->modelName}Resource(\${$ctx->camelSingular});
    }
PHP;
        }

        if (in_array('destroy', $allowed, true)) {
            $methodBlocks[] = <<<PHP
    public function destroy({$ctx->modelName} \${$ctx->camelSingular}): Response
    {
        \${$ctx->camelSingular}->delete();

        return response()->noContent();
    }
PHP;
        }

        $body = implode("\n\n", $methodBlocks);

        $content = <<<PHP
<?php

namespace App\Http\Controllers\Api;

{$imports}

{$middlewares}class {$ctx->modelName}Controller extends Controller
{
{$body}
}

PHP;

        $this->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $content);

        return "Created: app/Http/Controllers/Api/{$ctx->modelName}Controller.php";
    }

    /**
     * @param  array<int, string>  $allowed
     */
    protected function buildWebControllerImports(CrudContext $ctx, array $allowed): string
    {
        $imports = [
            "use App\\Models\\{$ctx->modelName};",
            'use Illuminate\\Routing\\Attributes\\Controllers\\Middleware;',
        ];

        if (in_array('index', $allowed, true)) {
            $imports[] = "use App\\Http\\Requests\\{$ctx->pluralModel}\\Search{$ctx->modelName}Request;";
        }
        if (in_array('store', $allowed, true)) {
            $imports[] = "use App\\Http\\Requests\\{$ctx->pluralModel}\\Store{$ctx->modelName}Request;";
        }
        if (in_array('update', $allowed, true)) {
            $imports[] = "use App\\Http\\Requests\\{$ctx->pluralModel}\\Update{$ctx->modelName}Request;";
        }
        if (array_intersect(['store', 'update', 'destroy'], $allowed) !== []) {
            $imports[] = 'use Illuminate\\Http\\RedirectResponse;';
        }
        if (array_intersect(['index', 'create', 'show', 'edit'], $allowed) !== []) {
            $imports[] = 'use Inertia\\Inertia;';
            $imports[] = 'use Inertia\\Response;';
        }

        sort($imports);

        return implode("\n", $imports);
    }

    /**
     * @param  array<int, string>  $allowed
     */
    protected function buildApiControllerImports(CrudContext $ctx, array $allowed): string
    {
        $imports = [
            'use App\\Http\\Controllers\\Controller;',
            "use App\\Http\\Resources\\{$ctx->modelName}Resource;",
            "use App\\Models\\{$ctx->modelName};",
            'use Illuminate\\Routing\\Attributes\\Controllers\\Middleware;',
        ];

        if (in_array('index', $allowed, true)) {
            $imports[] = "use App\\Http\\Requests\\{$ctx->pluralModel}\\Search{$ctx->modelName}Request;";
            $imports[] = 'use Illuminate\\Http\\Resources\\Json\\AnonymousResourceCollection;';
        }
        if (in_array('store', $allowed, true)) {
            $imports[] = "use App\\Http\\Requests\\{$ctx->pluralModel}\\Store{$ctx->modelName}Request;";
            $imports[] = 'use Illuminate\\Http\\JsonResponse;';
        }
        if (in_array('update', $allowed, true)) {
            $imports[] = "use App\\Http\\Requests\\{$ctx->pluralModel}\\Update{$ctx->modelName}Request;";
        }
        if (in_array('destroy', $allowed, true)) {
            $imports[] = 'use Illuminate\\Http\\Response;';
        }

        sort($imports);

        return implode("\n", $imports);
    }

    /**
     * @param  array<int, string>  $allowed
     */
    protected function buildPermissionMiddlewares(CrudContext $ctx, array $allowed): string
    {
        $groups = [
            'view' => array_values(array_intersect(['index', 'show'], $allowed)),
            'add' => array_values(array_intersect(['create', 'store'], $allowed)),
            'update' => array_values(array_intersect(['edit', 'update'], $allowed)),
            'delete' => array_values(array_intersect(['destroy'], $allowed)),
        ];

        $lines = [];
        foreach ($groups as $action => $only) {
            if ($only === []) {
                continue;
            }

            $onlyList = implode(', ', array_map(fn (string $m): string => "'{$m}'", $only));
            $lines[] = "#[Middleware('permission:{$action}_{$ctx->snakePlural}', only: [{$onlyList}])]";
        }

        return $lines !== [] ? implode("\n", $lines)."\n" : '';
    }

    public function registerPermissions(CrudContext $ctx): string
    {
        $seederPath = database_path('seeders/PermissionSeeder.php');

        if (! $this->files->exists($seederPath)) {
            return 'Skipped: database/seeders/PermissionSeeder.php not found.';
        }

        $content = $this->files->get($seederPath);

        if (str_contains($content, "'view_{$ctx->snakePlural}'")) {
            return "Skipped (exists): Permissions for [{$ctx->snakePlural}] already in PermissionSeeder.php";
        }

        $newPermissions = <<<PHP
            // {$ctx->modelName} Management
            'view_{$ctx->snakePlural}',
            'add_{$ctx->snakePlural}',
            'update_{$ctx->snakePlural}',
            'delete_{$ctx->snakePlural}',

PHP;

        $pattern = '/(\$permissions\s*=\s*\[\s*)(.*?)(\n\s*\];)/s';

        if (! preg_match($pattern, $content)) {
            return 'Warning: Could not append permissions to database/seeders/PermissionSeeder.php.';
        }

        $updatedContent = preg_replace($pattern, "$1$2\n{$newPermissions}$3", $content);
        $this->files->put($seederPath, $updatedContent);

        return 'Updated: Added permissions (view, add, update, delete) to database/seeders/PermissionSeeder.php';
    }

    protected function buildSearchRequestContent(CrudContext $ctx): string
    {
        return <<<PHP
<?php

namespace App\Http\Requests\\{$ctx->pluralModel};

use MenaEhab\InertiaToolkit\Rules\PerPageRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class Search{$ctx->modelName}Request extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', new PerPageRule],
        ];
    }
}

PHP;
    }

    protected function buildWriteRequestContent(CrudContext $ctx, string $type): string
    {
        $hasUnique = $type === 'Update' && collect($ctx->columns)->contains(fn (CrudColumn $c) => $c->unique);
        $ruleImport = $hasUnique ? "use Illuminate\Validation\Rule;\n" : '';

        $ruleLines = [];
        foreach ($ctx->columns as $col) {
            $rules = $col->toValidationRules($ctx->snakePlural);

            if ($type === 'Update' && $col->unique) {
                $rules = array_filter($rules, fn (string $r) => ! str_starts_with($r, "'unique:"));
                $rules[] = "Rule::unique('{$ctx->snakePlural}', '{$col->name}')->ignore(\$this->route('{$ctx->snakeSingular}'))";
            }

            $ruleLines[] = "            '{$col->name}' => [".implode(', ', $rules).'],';
        }

        $rulesBlock = implode("\n", $ruleLines);

        return <<<PHP
<?php

namespace App\Http\Requests\\{$ctx->pluralModel};

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
{$ruleImport}
class {$type}{$ctx->modelName}Request extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
{$rulesBlock}
        ];
    }
}

PHP;
    }

    protected function ensureDirectoryExists(string $dir): void
    {
        if (! $this->files->isDirectory($dir)) {
            $this->files->makeDirectory($dir, 0755, true);
        }
    }
}
