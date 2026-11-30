<?php

namespace MenaEhab\InertiaToolkit\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Selectable
{
    /**
     * Scope a query to only include selectable fields for dropdowns.
     *
     * @param  array<int, string>|string|null  $columns
     */
    public function scopeSelectable(Builder $query, ?string $search = null, array|string|null $columns = null, ?int $limit = null): Builder
    {
        $cols = (array) ($columns ?? $this->getSelectableColumns());
        $labelColumn = $cols[1] ?? 'name';

        return $query
            ->select($cols)
            ->when(filled($search), fn (Builder $q) => $q->where($labelColumn, 'like', '%'.$search.'%'))
            ->orderBy($labelColumn)
            ->when($limit !== null, fn (Builder $q) => $q->limit($limit));
    }

    /**
     * Get the default columns for the selectable scope.
     *
     * @return array<int, string>
     */
    public function getSelectableColumns(): array
    {
        return ['id', 'name'];
    }
}
