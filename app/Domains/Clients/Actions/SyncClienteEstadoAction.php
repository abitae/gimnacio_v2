<?php

namespace App\Domains\Clients\Actions;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;

final class SyncClienteEstadoAction
{
    public function __construct(
        private readonly DebtResolver $debtResolver,
    ) {}

    public function execute(Cliente $cliente): Cliente
    {
        $deuda = (float) $this->debtResolver->totalForCliente($cliente->id);

        if ($deuda > 0 && $cliente->estado !== 'moroso') {
            $cliente->update(['estado' => 'moroso']);
        } elseif ($deuda <= 0 && $cliente->estado === 'moroso') {
            $cliente->update(['estado' => 'activo']);
        }

        return $cliente->fresh();
    }
}
