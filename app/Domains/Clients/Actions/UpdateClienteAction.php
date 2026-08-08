<?php

namespace App\Domains\Clients\Actions;

use App\Domains\Clients\Models\Cliente;
use Illuminate\Support\Facades\DB;

final class UpdateClienteAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Cliente $cliente, array $data): Cliente
    {
        return DB::transaction(function () use ($cliente, $data): Cliente {
            $cliente->update($data);

            return $cliente->fresh();
        });
    }
}
