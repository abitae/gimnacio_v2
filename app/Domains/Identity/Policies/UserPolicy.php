<?php

namespace App\Domains\Identity\Policies;

use App\Domains\Identity\Support\PermissionCatalog;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('usuario.ver');
    }

    public function view(User $user, User $model): bool
    {
        return $user->can('usuario.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('usuario.crear');
    }

    public function update(User $user, User $model): bool
    {
        if ($model->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME)
            && ! $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME)) {
            return false;
        }

        return $user->can('usuario.editar');
    }

    public function delete(User $user, User $model): bool
    {
        if ($model->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME)) {
            return false;
        }

        return $user->can('usuario.eliminar');
    }
}
