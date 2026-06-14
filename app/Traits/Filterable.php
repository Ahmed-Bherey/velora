<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait Filterable
{
    protected function applySearch(Builder $query, ?string $search, array $columns): Builder
    {
        if (!$search) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($search, $columns) {
            foreach ($columns as $column) {
                $q->orWhere($column, 'LIKE', "%{$search}%");
            }
        });
    }

    protected function applySorting(Builder $query, ?string $sortBy, ?string $sortDir, array $allowedSorts, string $default = 'created_at'): Builder
    {
        $sortBy  = in_array($sortBy, $allowedSorts) ? $sortBy : $default;
        $sortDir = in_array(strtolower((string) $sortDir), ['asc', 'desc']) ? strtolower($sortDir) : 'desc';

        return $query->orderBy($sortBy, $sortDir);
    }
}
