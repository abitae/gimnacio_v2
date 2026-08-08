<?php

namespace App\Domains\Clients\Services;

use App\Domains\Clients\Models\Cliente;

final class ClienteCodigoGenerator
{
    public function generate(): int
    {
        $last = Cliente::query()
            ->withoutGlobalScopes()
            ->lockForUpdate()
            ->max('codigo_cliente');

        return max(1, ((int) $last) + 1);
    }
}
