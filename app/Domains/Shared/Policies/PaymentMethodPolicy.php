<?php

namespace App\Domains\Shared\Policies;

use App\Domains\Shared\Models\PaymentMethod;
use App\Models\User;

class PaymentMethodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('metodo_pago.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('metodo_pago.crear');
    }

    public function update(User $user, PaymentMethod $paymentMethod): bool
    {
        return $user->can('metodo_pago.editar');
    }

    public function delete(User $user, PaymentMethod $paymentMethod): bool
    {
        return $user->can('metodo_pago.eliminar');
    }
}
