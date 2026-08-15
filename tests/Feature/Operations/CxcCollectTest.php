<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Operations\Actions\CollectDebtAction;
use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Operations\Models\ClientDebt;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Operations\Services\PosSaleOrchestrator;
use App\Domains\Shared\Models\PaymentMethod;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    session(['sucursal_id' => $this->sucursal->id]);
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
    $this->paymentMethod = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
});

test('cobra client debt parcial', function () {
    $producto = Producto::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio_venta' => 50, 'stock_actual' => 10]);

    app(PosSaleOrchestrator::class)->completeSale([
        'cliente_id' => $this->cliente->id,
        'items' => [['tipo' => 'producto', 'id' => $producto->id, 'cantidad' => 1]],
        'payment_method_id' => $this->paymentMethod->id,
        'es_credito' => true,
        'monto_inicial' => 0,
    ]);

    $debt = ClientDebt::query()->where('cliente_id', $this->cliente->id)->first();

    app(CollectDebtAction::class)->execute([
        'type' => 'client_debt',
        'id' => $debt->id,
        'monto' => 20,
        'payment_method_id' => $this->paymentMethod->id,
    ]);

    expect((float) $debt->fresh()->saldo_pendiente)->toBe(30.0);

    $this->assertDatabaseHas('pagos', [
        'concepto' => 'Pago a cuenta de deuda CxC',
    ]);
});

test('cobra cuota de enrollment', function () {
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 100]);
    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'cuotas',
        'numero_cuotas' => 2,
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $installment = $enrollment->installmentPlan->installments->first();

    app(CollectDebtAction::class)->execute([
        'type' => 'installment',
        'id' => $installment->id,
        'monto' => 25,
        'payment_method_id' => $this->paymentMethod->id,
    ]);

    expect((float) $installment->fresh()->saldo_pendiente)->toBeLessThan((float) $installment->monto);
    expect(CajaMovimiento::query()->where('categoria', CajaMovimiento::CATEGORIA_COBRO)->count())->toBe(1);
});

test('http cobro de cuota no duplica movimientos y emite ticket', function () {
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 100]);
    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'cuotas',
        'numero_cuotas' => 2,
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $installment = $enrollment->installmentPlan->installments->first();

    $this->from(route('operations.cxc.index'))
        ->post(route('operations.cxc.collect'), [
            'type' => 'installment',
            'id' => $installment->id,
            'monto' => 25,
            'payment_method_id' => $this->paymentMethod->id,
        ])
        ->assertRedirect()
        ->assertInertiaFlash('pago_ticket');

    expect(CajaMovimiento::query()->where('categoria', CajaMovimiento::CATEGORIA_COBRO)->count())->toBe(1);
});

test('debt resolver incluye client debts', function () {
    ClientDebt::create([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $this->cliente->id,
        'monto_total' => 80,
        'monto_pagado' => 0,
        'saldo_pendiente' => 80,
        'estado' => 'pendiente',
    ]);

    expect(app(DebtResolver::class)->totalForCliente($this->cliente))->toBe('80.00');
});
