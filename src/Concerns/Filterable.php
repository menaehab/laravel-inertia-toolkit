<?php

namespace MenaEhab\InertiaToolkit\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Filterable
{
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        foreach ($filters as $field => $value) {
            $query->when(! filled($value), function () {}, function ($query) use ($field, $value) {
                if (is_array($value)) {
                    $query->whereIn($field, $value);
                } else {
                    $query->where($field, $value);
                }
            });
        }

        return $query;
    }

    public function scopeFilterDate(Builder $query, ?string $from = null, ?string $to = null, string $column = 'date'): Builder
    {
        return $query
            ->when(filled($from), fn (Builder $q) => $q->whereDate($column, '>=', $from))
            ->when(filled($to), fn (Builder $q) => $q->whereDate($column, '<=', $to));
    }
}
