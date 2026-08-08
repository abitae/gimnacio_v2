<?php

namespace App\Domains\Operations\Policies;

use App\Domains\Operations\Models\Asistencia;
use App\Models\User;

class AsistenciaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('checking.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('checking.crear');
    }

    public function update(User $user, Asistencia $asistencia): bool
    {
        return $user->can('checking.editar');
    }
}
