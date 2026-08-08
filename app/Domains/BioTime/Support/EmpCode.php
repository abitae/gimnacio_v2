<?php

namespace App\Domains\BioTime\Support;

use App\Domains\Clients\Models\Cliente;

final class EmpCode
{
    public static function forCliente(Cliente $cliente): ?string
    {
        $codigo = trim((string) ($cliente->codigo_cliente ?? ''));

        return $codigo !== '' ? $codigo : null;
    }
}
