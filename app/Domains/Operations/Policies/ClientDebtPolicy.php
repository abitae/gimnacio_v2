<?php

namespace App\Domains\Operations\Policies;

use App\Models\User;

class ClientDebtPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('punto_venta.ver') || $user->can('reporte.cuentas_por_cobrar');
    }

    public function create(User $user): bool
    {
        return $user->can('punto_venta.crear');
    }
}
