<?php

namespace App\Domains\Rentals\Policies;

use App\Models\User;

class RentalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('alquiler.ver');
    }

    public function view(User $user): bool
    {
        return $user->can('alquiler.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('alquiler.crear');
    }

    public function update(User $user): bool
    {
        return $user->can('alquiler.editar');
    }

    public function delete(User $user): bool
    {
        return $user->can('alquiler.eliminar');
    }
}
