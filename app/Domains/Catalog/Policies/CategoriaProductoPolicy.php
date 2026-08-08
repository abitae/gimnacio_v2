<?php

namespace App\Domains\Catalog\Policies;

use App\Domains\Operations\Models\CategoriaProducto;
use App\Models\User;

class CategoriaProductoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('categoria_producto.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('categoria_producto.crear');
    }

    public function update(User $user, CategoriaProducto $categoria): bool
    {
        return $user->can('categoria_producto.editar');
    }

    public function delete(User $user, CategoriaProducto $categoria): bool
    {
        return $user->can('categoria_producto.eliminar');
    }
}
