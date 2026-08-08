<?php

namespace App\Domains\Hr\Policies;

use App\Domains\Hr\Models\Empleado;
use App\Models\User;

class EmpleadoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('empleado.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('empleado.crear');
    }

    public function update(User $user, Empleado $empleado): bool
    {
        return $user->can('empleado.editar');
    }

    public function delete(User $user, Empleado $empleado): bool
    {
        return $user->can('empleado.eliminar');
    }
}
