<?php

namespace App\Domains\Shared\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @mixin Model
 */
trait BelongsToSucursal
{
    protected static function bootBelongsToSucursal(): void
    {
        static::addGlobalScope('sucursal', function (Builder $builder): void {
            $sucursalId = session('sucursal_id');

            if ($sucursalId === null) {
                return;
            }

            if (static::allowsGlobalSucursalRecords()) {
                $builder->where(function (Builder $query) use ($sucursalId): void {
                    $query->where($query->getModel()->getTable().'.sucursal_id', $sucursalId)
                        ->orWhereNull($query->getModel()->getTable().'.sucursal_id');
                });

                return;
            }

            $builder->where($builder->getModel()->getTable().'.sucursal_id', $sucursalId);
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('sucursal_id') === null && session('sucursal_id') !== null) {
                $model->setAttribute('sucursal_id', session('sucursal_id'));
            }
        });
    }

    protected static function allowsGlobalSucursalRecords(): bool
    {
        return false;
    }
}
