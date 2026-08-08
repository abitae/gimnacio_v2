<?php

namespace App\Domains\Crm\Policies;

use App\Domains\Crm\Models\CrmMessage;
use App\Models\User;

class CrmMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('crm_mensaje.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('crm_mensaje.crear');
    }

    public function send(User $user): bool
    {
        return $user->can('crm_mensaje.enviar');
    }

    public function delete(User $user, CrmMessage $message): bool
    {
        return $user->can('crm_mensaje.eliminar');
    }
}
