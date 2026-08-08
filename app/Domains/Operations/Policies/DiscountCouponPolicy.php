<?php

namespace App\Domains\Operations\Policies;

use App\Domains\Operations\Models\DiscountCoupon;
use App\Models\User;

class DiscountCouponPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cupon.ver');
    }

    public function create(User $user): bool
    {
        return $user->can('cupon.crear');
    }

    public function update(User $user, DiscountCoupon $coupon): bool
    {
        return $user->can('cupon.editar');
    }

    public function delete(User $user, DiscountCoupon $coupon): bool
    {
        return $user->can('cupon.eliminar');
    }
}
