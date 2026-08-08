<?php

namespace App\Domains\Operations\Policies;

use App\Models\User;

class PosPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('punto_venta.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('punto_venta.crear');
    }
}
