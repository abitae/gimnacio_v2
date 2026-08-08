<?php

namespace App\Domains\Wellness\Policies;

use App\Models\User;

class TrainingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ejercicio_rutina.ver');
    }

    public function view(User $user): bool
    {
        return $user->can('ejercicio_rutina.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('ejercicio_rutina.crear');
    }

    public function update(User $user): bool
    {
        return $user->can('ejercicio_rutina.editar');
    }

    public function delete(User $user): bool
    {
        return $user->can('ejercicio_rutina.eliminar');
    }
}
