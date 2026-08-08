<?php

namespace App\Domains\Operations\Policies;

use App\Domains\Operations\Models\Venta;
use App\Models\User;

class VentaPolicy
{
    public function view(User $user, Venta $venta): bool
    {
        return $user->can('punto_venta.ver');
    }
}
