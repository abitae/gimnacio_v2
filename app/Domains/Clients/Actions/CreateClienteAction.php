<?php

namespace App\Domains\Clients\Actions;

use App\Domains\Clients\Models\Cliente;
use Illuminate\Support\Facades\DB;

final class CreateClienteAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Cliente
    {
        return DB::transaction(function () use ($data): Cliente {
            if (! isset($data['sucursal_id']) && session('sucursal_id') !== null) {
                $data['sucursal_id'] = session('sucursal_id');
            }

            return Cliente::create($data);
        });
    }
}
