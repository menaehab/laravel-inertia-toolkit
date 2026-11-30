<?php

namespace MenaEhab\InertiaToolkit\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Searchable
{
    public function scopeSearch(Builder $query, ?string $key, array|string $columns): Builder
    {
        if (blank($key)) {
            return $query;
        }

        if (is_string($columns)) {
            $columns = [$columns];
        }

        return $query->where(function (Builder $query) use ($key, $columns) {
            foreach ($columns as $column) {
                if (str_contains($column, '.')) {
                    [$relation, $relationColumn] = explode('.', $column, 2);
                    $query->orWhereRelation($relation, $relationColumn, 'like', '%'.$key.'%');
                } else {
                    $query->orWhere($column, 'like', '%'.$key.'%');
                }
            }
        });
    }
}
