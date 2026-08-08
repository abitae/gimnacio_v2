<?php

namespace Database\Seeders\Concerns;

use App\Domains\Shared\Models\Sucursal;
use Closure;

trait SeedsEachSucursal
{
    protected function eachSucursal(Closure $callback): void
    {
        Sucursal::query()->each(function (Sucursal $sucursal) use ($callback): void {
            session(['sucursal_id' => $sucursal->id]);
            $callback($sucursal);
        });

        session()->forget('sucursal_id');
    }

    protected function primarySucursal(): Sucursal
    {
        return Sucursal::query()->where('codigo', 'CENTRO')->firstOrFail();
    }
}
