<?php

namespace MenaEhab\InertiaToolkit\Support\Crud;

use Illuminate\Support\Str;
use InvalidArgumentException;

readonly class CrudColumn
{
    /**
     * Supported column types mapped to normalized names.
     *
     * @var array<string, string>
     */
    private const TYPE_ALIASES = [
        'str' => 'string',
        'string' => 'string',
        'varchar' => 'string',
        'text' => 'text',
        'longtext' => 'text',
        'int' => 'integer',
        'integer' => 'integer',
        'bigint' => 'bigint',
        'unsignedbiginteger' => 'bigint',
        'decimal' => 'decimal',
        'float' => 'float',
        'double' => 'float',
        'bool' => 'boolean',
        'boolean' => 'boolean',
        'date' => 'date',
        'datetime' => 'datetime',
        'timestamp' => 'timestamp',
        'foreign' => 'foreignId',
        'foreignid' => 'foreignId',
        'fk' => 'foreignId',
        'json' => 'json',
    ];

    public function __construct(
        public string $name,
        public string $type = 'string',
        public bool $nullable = false,
        public bool $unique = false,
    ) {}

    /**
     * Parse a single column specification (e.g., "amount:decimal:nullable").
     */
    public static function parse(string $spec): self
    {
        $parts = array_values(array_filter(array_map('trim', explode(':', trim($spec))), fn (string $p) => $p !== ''));

        if ($parts === []) {
            throw new InvalidArgumentException('Column specification cannot be empty.');
        }

        $name = Str::snake($parts[0]);
        $rawType = strtolower($parts[1] ?? (str_ends_with($name, '_id') ? 'foreignid' : 'string'));
        $type = self::TYPE_ALIASES[$rawType] ?? 'string';

        $modifiers = array_map('strtolower', array_slice($parts, 2));
        $nullable = in_array('nullable', $modifiers, true) || in_array('null', $modifiers, true);
        $unique = in_array('unique', $modifiers, true);

        return new self(
            name: $name,
            type: $type,
            nullable: $nullable,
            unique: $unique,
        );
    }

    /**
     * Parse a comma-separated list of column specifications.
     *
     * @return array<int, self>
     */
    public static function parseMany(string $input): array
    {
        $items = array_filter(array_map('trim', explode(',', $input)), fn (string $item) => $item !== '');

        return array_values(array_map(fn (string $spec) => self::parse($spec), $items));
    }

    public function isForeignKey(): bool
    {
        return $this->type === 'foreignId' || str_ends_with($this->name, '_id');
    }

    public function relationName(): string
    {
        return Str::camel(Str::beforeLast($this->name, '_id'));
    }

    public function relatedModelName(): string
    {
        return Str::studly(Str::beforeLast($this->name, '_id'));
    }

    public function relatedTableName(): string
    {
        return Str::snake(Str::plural(Str::beforeLast($this->name, '_id')));
    }

    public function toMigrationLine(): string
    {
        if ($this->type === 'foreignId') {
            $line = "\$table->foreignId('{$this->name}')";
            if ($this->nullable) {
                $line .= '->nullable()->constrained()->nullOnDelete()';
            } else {
                $line .= '->constrained()->cascadeOnDelete()';
            }

            return $line.';';
        }

        $line = match ($this->type) {
            'decimal' => "\$table->decimal('{$this->name}', 15, 2)",
            'bigint' => "\$table->bigInteger('{$this->name}')",
            default => "\$table->{$this->type}('{$this->name}')",
        };

        if ($this->nullable) {
            $line .= '->nullable()';
        }

        if ($this->unique) {
            $line .= '->unique()';
        }

        if ($this->type === 'boolean' && ! $this->nullable) {
            $line .= '->default(false)';
        }

        return $line.';';
    }

    public function toCastEntry(): ?string
    {
        return match ($this->type) {
            'boolean' => "'{$this->name}' => 'boolean',",
            'integer', 'bigint', 'foreignId' => "'{$this->name}' => 'integer',",
            'decimal', 'float' => "'{$this->name}' => 'float',",
            'date' => "'{$this->name}' => 'date',",
            'datetime', 'timestamp' => "'{$this->name}' => 'datetime',",
            'json' => "'{$this->name}' => 'array',",
            default => null,
        };
    }

    /**
     * @return array<int, string>
     */
    public function toValidationRules(string $tableName): array
    {
        $rules = [$this->nullable ? "'nullable'" : "'required'"];

        $typeRules = match ($this->type) {
            'string' => ["'string'", "'max:255'"],
            'text' => ["'string'"],
            'integer', 'bigint' => ["'integer'"],
            'decimal', 'float' => ["'numeric'"],
            'boolean' => ["'boolean'"],
            'date', 'datetime', 'timestamp' => ["'date'"],
            'foreignId' => ["'integer'", "'exists:{$this->relatedTableName()},id'"],
            'json' => ["'array'"],
            default => ["'string'"],
        };

        $rules = array_merge($rules, $typeRules);

        if ($this->unique) {
            $rules[] = "'unique:{$tableName},{$this->name}'";
        }

        return $rules;
    }

    public function toFactoryLine(): string
    {
        if ($this->isForeignKey()) {
            return "'{$this->name}' => \\App\\Models\\{$this->relatedModelName()}::factory(),";
        }

        $faker = match ($this->type) {
            'string' => $this->name === 'name' ? 'fake()->name()' : 'fake()->words(3, true)',
            'text' => 'fake()->sentence()',
            'integer', 'bigint' => 'fake()->numberBetween(1, 100)',
            'decimal', 'float' => 'fake()->randomFloat(2, 10, 1000)',
            'boolean' => 'fake()->boolean()',
            'date' => 'fake()->date()',
            'datetime', 'timestamp' => 'fake()->dateTime()->format(\'Y-m-d H:i:s\')',
            'json' => '[]',
            default => 'fake()->word()',
        };

        return "'{$this->name}' => {$faker},";
    }

    public function toTypeScriptProperty(): string
    {
        $tsType = match ($this->type) {
            'integer', 'bigint', 'decimal', 'float', 'foreignId' => 'number',
            'boolean' => 'boolean',
            'json' => 'Record<string, unknown>',
            default => 'string',
        };

        return $this->nullable
            ? "{$this->name}?: {$tsType} | null;"
            : "{$this->name}: {$tsType};";
    }

    public function toReactFormDefault(string $propVar): string
    {
        return match ($this->type) {
            'boolean' => "{$this->name}: Boolean({$propVar}?.{$this->name} ?? false),",
            'integer', 'bigint', 'decimal', 'float', 'foreignId' => "{$this->name}: {$propVar}?.{$this->name}?.toString() ?? '',",
            'json' => "{$this->name}: {$propVar}?.{$this->name} ? JSON.stringify({$propVar}.{$this->name}) : '',",
            default => "{$this->name}: {$propVar}?.{$this->name} ?? '',",
        };
    }

    public function toReactFormTsType(): string
    {
        return match ($this->type) {
            'boolean' => "{$this->name}: boolean;",
            default => "{$this->name}: string;",
        };
    }
}
