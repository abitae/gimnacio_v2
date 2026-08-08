<?php

namespace App\Domains\Analytics\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait AppliesReportFilters
{
    /**
     * @param  Builder<Model>  $query
     */
    protected function applyDateRange(Builder $query, array $filters, string $column): Builder
    {
        if (! empty($filters['from'])) {
            $query->whereDate($column, '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate($column, '<=', $filters['to']);
        }

        return $query;
    }

    protected function sucursalId(array $filters): int
    {
        return (int) $filters['sucursal_id'];
    }
}
