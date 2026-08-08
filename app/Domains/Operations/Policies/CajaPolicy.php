<?php

namespace App\Domains\Operations\Policies;

use App\Domains\Operations\Models\Caja;
use App\Models\User;

class CajaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('caja.ver');
    }

    public function view(User $user, Caja $caja): bool
    {
        return $user->can('caja.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('caja.crear');
    }

    public function update(User $user, Caja $caja): bool
    {
        return $user->can('caja.editar');
    }

    public function manualMovement(User $user, Caja $caja): bool
    {
        return $user->can('caja.movimiento_manual');
    }
}
