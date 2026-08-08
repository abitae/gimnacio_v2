<?php

namespace App\Domains\Operations\Services;

use App\Domains\Operations\Models\DiscountCoupon;
use InvalidArgumentException;

final class CouponValidatorService
{
    public function __construct(
        private readonly PosCartService $cartService,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $carrito
     * @return array{coupon_id: int, monto: float}
     */
    public function validateForCart(string $codigo, array $carrito, float $descuentoManual = 0): array
    {
        $codigo = strtoupper(trim($codigo));

        if ($codigo === '') {
            throw new InvalidArgumentException('Ingresa el código del cupón.');
        }

        $coupon = DiscountCoupon::query()->where('codigo', $codigo)->first();

        if (! $coupon) {
            throw new InvalidArgumentException('Cupón no encontrado.');
        }

        if (! $coupon->puedeUsarse()) {
            throw new InvalidArgumentException('El cupón no está vigente o ya alcanzó el límite de usos.');
        }

        if (! $coupon->aplicaA('pos')) {
            throw new InvalidArgumentException('Este cupón no aplica para ventas en POS.');
        }

        $base = $this->cartService->calculateSubtotal($carrito) - $descuentoManual;
        $monto = (float) $coupon->calcularDescuento($base);

        return [
            'coupon_id' => (int) $coupon->id,
            'monto' => round($monto, 2),
        ];
    }
}
