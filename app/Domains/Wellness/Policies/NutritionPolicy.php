<?php

namespace App\Domains\Wellness\Policies;

use App\Models\User;

class NutritionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('gestion_nutricional.ver');
    }

    public function view(User $user): bool
    {
        return $user->can('gestion_nutricional.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('gestion_nutricional.crear');
    }

    public function update(User $user): bool
    {
        return $user->can('gestion_nutricional.editar');
    }

    public function delete(User $user): bool
    {
        return $user->can('gestion_nutricional.eliminar');
    }
}
