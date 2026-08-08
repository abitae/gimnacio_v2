<?php

namespace App\Domains\Shared\Policies;

use App\Domains\Identity\Support\PermissionCatalog;
use App\Domains\Shared\Models\Empresa;
use App\Models\User;

class EmpresaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME);
    }

    public function update(User $user, Empresa $empresa): bool
    {
        return $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME);
    }
}
