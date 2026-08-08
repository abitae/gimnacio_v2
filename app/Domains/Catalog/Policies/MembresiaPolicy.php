<?php

namespace App\Domains\Catalog\Policies;

use App\Domains\Catalog\Models\Membresia;
use App\Models\User;

class MembresiaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('membresia.ver');
    }

    public function view(User $user, Membresia $membresia): bool
    {
        return $user->can('membresia.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('membresia.crear');
    }

    public function update(User $user, Membresia $membresia): bool
    {
        return $user->can('membresia.editar');
    }

    public function delete(User $user, Membresia $membresia): bool
    {
        return $user->can('membresia.eliminar');
    }
}
