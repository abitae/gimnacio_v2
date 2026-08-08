<?php

namespace App\Domains\Identity\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('rol.ver');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can('rol.editar');
    }
}
