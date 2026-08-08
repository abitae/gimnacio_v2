<?php

use App\Domains\Operations\Services\PosCartService;

test('calculate subtotal suma items', function () {
    $subtotal = app(PosCartService::class)->calculateSubtotal([
        ['precio' => 10, 'cantidad' => 2],
        ['precio' => 5, 'cantidad' => 1, 'descuento' => 1],
    ]);

    expect($subtotal)->toBe(24.0);
});

test('calculate totals aplica descuentos manuales y cupon', function () {
    $totals = app(PosCartService::class)->calculateTotals(
        [['precio' => 100, 'cantidad' => 1]],
        descuentoManual: 10,
        montoDescuentoCupon: 5,
    );

    expect($totals->total)->toBe(85.0);
});
