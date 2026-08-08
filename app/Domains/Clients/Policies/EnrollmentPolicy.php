<?php

namespace App\Domains\Clients\Policies;

use App\Domains\Clients\Models\Enrollment;
use App\Models\User;

class EnrollmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('matricula_cliente.ver');
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        return $user->can('matricula_cliente.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('matricula_cliente.crear');
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        return $user->can('matricula_cliente.editar');
    }

    public function collectPayment(User $user, Enrollment $enrollment): bool
    {
        return $user->can('matricula_cliente.editar');
    }
}
