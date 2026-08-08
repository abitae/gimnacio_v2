<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Operations\Models\Producto;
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
        'precio_venta' => 10,
        'stock_actual' => 5,
    ]);
});

function abrirCajaOperaciones(): void
{
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
}

test('venta contado descuenta stock y registra ingreso', function () {
    abrirCajaOperaciones();

    $venta = app(PosSaleOrchestrator::class)->completeSale([
        'items' => [
            ['tipo' => 'producto', 'id' => test()->producto->id, 'cantidad' => 2],
        ],
        'payment_method_id' => test()->paymentMethod->id,
    ]);

    expect((float) $venta->total)->toBe(20.0)
        ->and(test()->producto->fresh()->stock_actual)->toBe(3);

    $this->assertDatabaseHas('venta_items', ['venta_id' => $venta->id]);
});

test('venta credito crea client debt', function () {
    abrirCajaOperaciones();
    $cliente = Cliente::factory()->create(['sucursal_id' => test()->sucursal->id]);

    $venta = app(PosSaleOrchestrator::class)->completeSale([
        'cliente_id' => $cliente->id,
        'items' => [
            ['tipo' => 'producto', 'id' => test()->producto->id, 'cantidad' => 1],
        ],
        'payment_method_id' => test()->paymentMethod->id,
        'es_credito' => true,
        'monto_inicial' => 0,
    ]);

    expect($venta->es_credito)->toBeTrue();
    $this->assertDatabaseHas('client_debts', [
        'venta_id' => $venta->id,
        'cliente_id' => $cliente->id,
        'saldo_pendiente' => 10,
    ]);
});

test('venta sin caja abierta falla', function () {
    expect(fn () => app(PosSaleOrchestrator::class)->completeSale([
        'items' => [
            ['tipo' => 'producto', 'id' => test()->producto->id, 'cantidad' => 1],
        ],
        'payment_method_id' => test()->paymentMethod->id,
    ]))->toThrow(InvalidArgumentException::class);
});

test('venta falla con stock insuficiente', function () {
    abrirCajaOperaciones();

    expect(fn () => app(PosSaleOrchestrator::class)->completeSale([
        'items' => [
            ['tipo' => 'producto', 'id' => test()->producto->id, 'cantidad' => 99],
        ],
        'payment_method_id' => test()->paymentMethod->id,
    ]))->toThrow(InvalidArgumentException::class);
});
