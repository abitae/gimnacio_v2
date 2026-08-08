<?php

namespace App\Domains\Clients\Policies;

use App\Domains\Clients\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cliente.ver');
    }

    public function view(User $user, Cliente $cliente): bool
    {
        return $user->can('cliente.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('cliente.crear');
    }

    public function update(User $user, Cliente $cliente): bool
    {
        return $user->can('cliente.editar');
    }

    public function delete(User $user, Cliente $cliente): bool
    {
        return $user->can('cliente.eliminar');
    }
}
