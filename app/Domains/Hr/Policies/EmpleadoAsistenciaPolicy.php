<?php

namespace App\Domains\Hr\Policies;

use App\Domains\Hr\Models\EmpleadoAsistencia;
use App\Models\User;

class EmpleadoAsistenciaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('asistencia_empleado.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('asistencia_empleado.crear');
    }

    public function update(User $user, EmpleadoAsistencia $asistencia): bool
    {
        return $user->can('asistencia_empleado.crear');
    }
}
