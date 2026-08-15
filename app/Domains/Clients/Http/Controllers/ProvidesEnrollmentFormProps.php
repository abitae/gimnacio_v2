<?php

namespace App\Domains\Clients\Http\Controllers;

use App\Domains\Catalog\Models\Clase;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Models\PaymentMethod;
use Illuminate\Support\Collection;

trait ProvidesEnrollmentFormProps
{
    /**
     * @return array{
     *     clientes: Collection,
     *     membresias: Collection,
     *     clases: Collection,
     *     payment_methods: Collection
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
            'payment_methods' => PaymentMethod::query()
                ->where('activo', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'codigo']),
        ];
    }
}
