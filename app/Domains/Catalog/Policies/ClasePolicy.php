<?php

namespace App\Domains\Catalog\Policies;

use App\Domains\Catalog\Models\Clase;
use App\Models\User;

class ClasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('clase.ver');
    }

    public function view(User $user, Clase $clase): bool
    {
        return $user->can('clase.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('clase.crear');
    }

    public function update(User $user, Clase $clase): bool
    {
        return $user->can('clase.editar');
    }

    public function delete(User $user, Clase $clase): bool
    {
        return $user->can('clase.eliminar');
    }
}
