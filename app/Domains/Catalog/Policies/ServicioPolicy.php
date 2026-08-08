<?php

namespace App\Domains\Catalog\Policies;

use App\Domains\Operations\Models\Servicio;
use App\Models\User;

class ServicioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('servicio.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('servicio.crear');
    }

    public function update(User $user, Servicio $servicio): bool
    {
        return $user->can('servicio.editar');
    }

    public function delete(User $user, Servicio $servicio): bool
    {
        return $user->can('servicio.eliminar');
    }
}
