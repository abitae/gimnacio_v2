<?php

namespace App\Domains\Catalog\Policies;

use App\Domains\Operations\Models\Producto;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('producto.ver') || $user->can('punto_venta.ver');
    }

    public function view(User $user, Producto $producto): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('producto.crear') || $user->can('punto_venta.crear');
    }

    public function update(User $user, Producto $producto): bool
    {
        return $user->can('producto.editar');
    }

    public function delete(User $user, Producto $producto): bool
    {
        return $user->can('producto.eliminar');
    }

    public function adjustStock(User $user, Producto $producto): bool
    {
        return $user->can('producto.editar');
    }
}
