<?php

namespace MenaEhab\InertiaToolkit\Support\Crud;

use Illuminate\Support\Str;

readonly class CrudContext
{
    public string $modelName;

    public string $pluralModel;

    public string $camelSingular;

    public string $camelPlural;

    public string $snakeSingular;

    public string $snakePlural;

    public string $kebabSingular;

    public string $kebabPlural;

    /**
     * @param  array<int, CrudColumn>  $columns
     */
    public function __construct(
        string $rawName,
        public array $columns = [],
    ) {
        $this->modelName = Str::studly(trim($rawName));
        $this->pluralModel = Str::studly(Str::plural($this->modelName));
        $this->camelSingular = Str::camel($this->modelName);
        $this->camelPlural = Str::camel(Str::plural($this->modelName));
        $this->snakeSingular = Str::snake($this->modelName);
        $this->snakePlural = Str::snake(Str::plural($this->modelName));
        $this->kebabSingular = Str::kebab($this->modelName);
        $this->kebabPlural = Str::kebab(Str::plural($this->modelName));
    }

    /**
     * @return array<int, CrudColumn>
     */
    public function foreignKeyColumns(): array
    {
        return array_values(array_filter($this->columns, fn (CrudColumn $col) => $col->isForeignKey()));
    }

    public function displayColumn(): string
    {
        foreach ($this->columns as $column) {
            if ($column->type === 'string' && ! $column->isForeignKey()) {
                return $column->name;
            }
        }

        return $this->columns[0]->name ?? 'id';
    }
}
