<?php

namespace App\Domains\Operations\Services;

use App\Domains\Operations\Data\CartTotals;

final class PosCartService
{
    public const IGV_RATE_NUMERATOR = 18;

    public const IGV_RATE_DENOMINATOR = 118;

    /**
     * @param  array<int, array<string, mixed>>  $carrito
     */
    public function calculateSubtotal(array $carrito): float
    {
        $subtotal = 0.0;

        foreach ($carrito as $item) {
            $precioItem = ((float) ($item['precio'] ?? 0) * (int) ($item['cantidad'] ?? 1))
                - (float) ($item['descuento'] ?? 0);
            $subtotal += $precioItem;
        }

        return round($subtotal, 2);
    }

    /**
     * @param  array<int, array<string, mixed>>  $carrito
     */
    public function calculateTotals(
        array $carrito,
        float $descuentoManual = 0,
        float $montoDescuentoCupon = 0,
    ): CartTotals {
        $subtotal = $this->calculateSubtotal($carrito);
        $base = max(0, $subtotal - $descuentoManual - $montoDescuentoCupon);
        $igv = round($base * self::IGV_RATE_NUMERATOR / self::IGV_RATE_DENOMINATOR, 2);
        $subtotalSinIgv = round($base - $igv, 2);

        return new CartTotals(
            subtotal: $subtotal,
            descuentoManual: round($descuentoManual, 2),
            montoDescuentoCupon: round($montoDescuentoCupon, 2),
            base: round($base, 2),
            igv: $igv,
            subtotalSinIgv: $subtotalSinIgv,
            total: round($base, 2),
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $carrito
     * @return array{coupon_id: int, monto: float}
     */
    public function resolveCouponDiscount(string $codigo, array $carrito, float $descuentoManual = 0): array
    {
        return app(CouponValidatorService::class)->validateForCart($codigo, $carrito, $descuentoManual);
    }
}
