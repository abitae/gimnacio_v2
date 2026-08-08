<?php

namespace App\Domains\Crm\Policies;

use App\Domains\Crm\Models\CrmTask;
use App\Models\User;

class CrmTaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('crm.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('crm.crear');
    }

    public function update(User $user, CrmTask $task): bool
    {
        return $user->can('crm.editar');
    }

    public function delete(User $user, CrmTask $task): bool
    {
        return $user->can('crm.eliminar');
    }
}
