<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Hr\Models\Empleado;
use App\Domains\Operations\Models\CajaMovimiento;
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
        ->and(test()->producto->fresh()->stock_actual)->toBe(3)
        ->and($venta->cliente_id)->toBeNull()
        ->and($venta->empleado_id)->toBeNull();

    $this->assertDatabaseHas('venta_items', ['venta_id' => $venta->id]);
    $this->assertDatabaseHas('caja_movimientos', [
        'referencia_tipo' => $venta::class,
        'referencia_id' => $venta->id,
        'categoria' => CajaMovimiento::CATEGORIA_VENTA,
        'payment_method_id' => test()->paymentMethod->id,
    ]);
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

test('venta a empleado persiste empleado_id', function () {
    abrirCajaOperaciones();
    $empleado = Empleado::factory()->create(['sucursal_id' => test()->sucursal->id]);

    $venta = app(PosSaleOrchestrator::class)->completeSale([
        'empleado_id' => $empleado->id,
        'items' => [
            ['tipo' => 'producto', 'id' => test()->producto->id, 'cantidad' => 1],
        ],
        'payment_method_id' => test()->paymentMethod->id,
    ]);

    expect($venta->empleado_id)->toBe($empleado->id)
        ->and($venta->cliente_id)->toBeNull()
        ->and($venta->es_credito)->toBeFalse();
});

test('http rechaza cliente y empleado juntos', function () {
    abrirCajaOperaciones();
    $cliente = Cliente::factory()->create(['sucursal_id' => test()->sucursal->id]);
    $empleado = Empleado::factory()->create(['sucursal_id' => test()->sucursal->id]);

    $this->from(route('operations.pos.index'))
        ->post(route('operations.pos.complete'), [
            'cliente_id' => $cliente->id,
            'empleado_id' => $empleado->id,
            'items' => [
                ['tipo' => 'producto', 'id' => test()->producto->id, 'cantidad' => 1],
            ],
            'payment_method_id' => test()->paymentMethod->id,
        ])
        ->assertRedirect(route('operations.pos.index'))
        ->assertSessionHasErrors('empleado_id');

    expect(Venta::query()->count())->toBe(0);
});

test('http rechaza credito sin cliente', function () {
    abrirCajaOperaciones();

    $this->from(route('operations.pos.index'))
        ->post(route('operations.pos.complete'), [
            'es_credito' => true,
            'items' => [
                ['tipo' => 'producto', 'id' => test()->producto->id, 'cantidad' => 1],
            ],
            'payment_method_id' => test()->paymentMethod->id,
        ])
        ->assertRedirect(route('operations.pos.index'))
        ->assertSessionHasErrors('es_credito');
});
