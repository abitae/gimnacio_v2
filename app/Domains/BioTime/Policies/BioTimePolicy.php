<?php

namespace App\Domains\BioTime\Policies;

use App\Models\User;

class BioTimePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('biotime.ver');
    }

    public function view(User $user): bool
    {
        return $user->can('biotime.ver');
    }

    public function update(User $user): bool
    {
        return $user->can('biotime.editar');
    }
}
