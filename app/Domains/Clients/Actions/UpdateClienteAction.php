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
            if (array_key_exists('codigo_cliente', $data)) {
                $data['codigo_cliente'] = (int) $data['codigo_cliente'];
            }

            $cliente->update($data);

            return $cliente->fresh();
        });
    }
}
