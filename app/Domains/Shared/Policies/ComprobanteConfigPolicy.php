<?php

namespace App\Domains\Shared\Policies;

use App\Domains\Identity\Support\PermissionCatalog;
use App\Domains\Shared\Models\ComprobanteConfig;
use App\Models\User;

class ComprobanteConfigPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME)
            || $user->hasRole(PermissionCatalog::BRANCH_ADMIN_ROLE_NAME);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ComprobanteConfig $config): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ComprobanteConfig $config): bool
    {
        return $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME);
    }
}
