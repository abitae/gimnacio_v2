<?php

use App\Domains\Operations\Models\DiscountCoupon;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Models\Venta;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Operations\Services\PosSaleOrchestrator;
use App\Domains\Shared\Models\PaymentMethod;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    session(['sucursal_id' => $this->sucursal->id]);
    $this->paymentMethod = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->producto = Producto::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'precio_venta' => 100,
        'stock_actual' => 5,
    ]);
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
});

test('venta con cupon aplica descuento server side', function () {
    DiscountCoupon::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'codigo' => 'MITAD',
        'tipo_descuento' => 'porcentaje',
        'valor_descuento' => 50,
    ]);

    $venta = app(PosSaleOrchestrator::class)->completeSale([
        'items' => [
            ['tipo' => 'producto', 'id' => $this->producto->id, 'cantidad' => 1],
        ],
        'payment_method_id' => $this->paymentMethod->id,
        'codigo_cupon' => 'MITAD',
    ]);

    expect((float) $venta->total)->toBe(50.0)
        ->and((float) $venta->monto_descuento_cupon)->toBe(50.0);
});

test('http venta devuelve flash de ticket', function () {
    $response = $this->from(route('operations.pos.index'))
        ->post(route('operations.pos.complete'), [
            'items' => [
                ['tipo' => 'producto', 'id' => $this->producto->id, 'cantidad' => 1],
            ],
            'payment_method_id' => $this->paymentMethod->id,
        ]);

    $response->assertRedirect()
        ->assertInertiaFlash('venta_ticket');

    $venta = Venta::query()->first();

    expect($venta)->not->toBeNull();
});

test('endpoint ticket json devuelve datos de venta', function () {
    $venta = app(PosSaleOrchestrator::class)->completeSale([
        'items' => [
            ['tipo' => 'producto', 'id' => $this->producto->id, 'cantidad' => 1],
        ],
        'payment_method_id' => $this->paymentMethod->id,
    ]);

    $this->getJson(route('operations.pos.ticket', $venta))
        ->assertOk()
        ->assertJsonPath('numero_venta', $venta->numero_venta)
        ->assertJsonPath('total', $venta->total);
});
