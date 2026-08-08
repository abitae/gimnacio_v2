<?php

namespace App\Domains\Clients\Http\Controllers;

use App\Domains\Catalog\Models\Clase;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use Illuminate\Support\Collection;

trait ProvidesEnrollmentFormProps
{
    /**
     * @return array{
     *     clientes: Collection,
     *     membresias: Collection,
     *     clases: Collection
     * }
     */
    protected function enrollmentFormProps(): array
    {
        return [
            'clientes' => Cliente::query()
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get(['id', 'codigo_cliente', 'nombres', 'apellidos']),
            'membresias' => Membresia::query()
                ->where('activa', true)
                ->orderBy('nombre')
                ->get(),
            'clases' => Clase::query()
                ->where('activa', true)
                ->orderBy('nombre')
                ->get(),
        ];
    }
}
