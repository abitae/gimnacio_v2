<?php

namespace App\Domains\Crm\Policies;

use App\Domains\Crm\Models\Campaign;
use App\Models\User;

class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('crm.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('crm.crear');
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $user->can('crm.editar');
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        return $user->can('crm.eliminar');
    }
}
