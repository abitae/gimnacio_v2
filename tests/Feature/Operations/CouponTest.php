<?php

use App\Domains\Operations\Models\DiscountCoupon;
use App\Domains\Operations\Services\CouponValidatorService;
use App\Domains\Operations\Services\PosCartService;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    session(['sucursal_id' => $this->sucursal->id]);
});

test('valida cupon porcentaje activo', function () {
    DiscountCoupon::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'codigo' => 'DESC10',
        'tipo_descuento' => 'porcentaje',
        'valor_descuento' => 10,
    ]);

    $result = app(CouponValidatorService::class)->validateForCart('DESC10', [
        ['precio' => 100, 'cantidad' => 1],
    ]);

    expect($result['monto'])->toBe(10.0);
});

test('rechaza cupon inexistente', function () {
    expect(fn () => app(CouponValidatorService::class)->validateForCart('NOEXISTE', [
        ['precio' => 50, 'cantidad' => 1],
    ]))->toThrow(InvalidArgumentException::class);
});

test('rechaza cupon vencido', function () {
    DiscountCoupon::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'codigo' => 'VENCIDO',
        'fecha_fin' => now()->subDay(),
    ]);

    expect(fn () => app(CouponValidatorService::class)->validateForCart('VENCIDO', [
        ['precio' => 50, 'cantidad' => 1],
    ]))->toThrow(InvalidArgumentException::class);
});

test('pos cart service calcula totales con igv', function () {
    $totals = app(PosCartService::class)->calculateTotals([
        ['precio' => 118, 'cantidad' => 1],
    ]);

    expect($totals->total)->toBe(118.0)
        ->and($totals->igv)->toBe(18.0);
});
