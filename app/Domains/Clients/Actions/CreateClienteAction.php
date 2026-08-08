<?php

namespace App\Domains\Clients\Actions;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\ClienteCodigoGenerator;
use Illuminate\Support\Facades\DB;

final class CreateClienteAction
{
    public function __construct(
        private readonly ClienteCodigoGenerator $codigoGenerator,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Cliente
    {
        return DB::transaction(function () use ($data): Cliente {
            if (! isset($data['sucursal_id']) && session('sucursal_id') !== null) {
                $data['sucursal_id'] = session('sucursal_id');
            }

            $codigo = $data['codigo_cliente'] ?? null;
            $data['codigo_cliente'] = ($codigo !== null && $codigo !== '')
                ? (int) $codigo
                : $this->codigoGenerator->generate();

            return Cliente::create($data);
        });
    }
}
