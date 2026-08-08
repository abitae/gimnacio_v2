<?php

namespace App\Domains\Operations\Data;

final readonly class CartTotals
{
    public function __construct(
        public float $subtotal,
        public float $descuentoManual,
        public float $montoDescuentoCupon,
        public float $base,
        public float $igv,
        public float $subtotalSinIgv,
        public float $total,
    ) {}

    /**
     * @return array<string, float>
     */
    public function toArray(): array
    {
        return [
            'subtotal' => $this->subtotal,
            'descuento_manual' => $this->descuentoManual,
            'monto_descuento_cupon' => $this->montoDescuentoCupon,
            'base' => $this->base,
            'igv' => $this->igv,
            'subtotal_sin_igv' => $this->subtotalSinIgv,
            'total' => $this->total,
        ];
    }
}
