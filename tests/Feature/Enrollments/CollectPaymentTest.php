<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CollectEnrollmentPaymentAction;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Pago;
use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Shared\Models\PaymentMethod;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    $this->cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->paymentMethod = PaymentMethod::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Efectivo',
    ]);
    $this->membresia = Membresia::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Plan Mensual',
        'precio' => 100,
    ]);
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
});

test('cobra pago parcial contado', function () {
    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $pago = app(CollectEnrollmentPaymentAction::class)->execute($enrollment, [
        'monto' => 40,
        'payment_method_id' => $this->paymentMethod->id,
        'user_id' => $this->user->id,
    ]);

    expect((float) $enrollment->fresh()->saldo_pendiente)->toBe(60.0)
        ->and($pago->caja_id)->not->toBeNull();
    $this->assertDatabaseCount('pagos', 1);
    $this->assertDatabaseHas('pagos', [
        'concepto' => 'Pago a cuenta · Plan Mensual',
        'caja_id' => $pago->caja_id,
    ]);
    $this->assertDatabaseHas('caja_movimientos', [
        'referencia_tipo' => Pago::class,
        'referencia_id' => $pago->id,
        'categoria' => CajaMovimiento::CATEGORIA_COBRO,
        'origen_modulo' => CajaMovimiento::ORIGEN_MATRICULA,
        'concepto' => 'Pago a cuenta · Plan Mensual · Efectivo',
        'payment_method_id' => $this->paymentMethod->id,
    ]);
});

test('cobra pago total contado', function () {
    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    app(CollectEnrollmentPaymentAction::class)->execute($enrollment, [
        'monto' => 100,
        'payment_method_id' => $this->paymentMethod->id,
        'user_id' => $this->user->id,
    ]);

    expect((float) $enrollment->fresh()->saldo_pendiente)->toBe(0.0);
    $this->assertDatabaseHas('pagos', [
        'concepto' => 'Pago de matrícula · Plan Mensual',
    ]);
});

test('cobra cuota parcial vía http', function () {
    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'cuotas',
        'numero_cuotas' => 2,
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $installment = $enrollment->installmentPlan->installments->first();

    $this->from(route('enrollments.show', $enrollment))
        ->post(route('enrollments.collect-payment', $enrollment), [
            'monto' => 25,
            'payment_method_id' => $this->paymentMethod->id,
            'installment_id' => $installment->id,
        ])
        ->assertRedirect()
        ->assertInertiaFlash('pago_ticket');

    expect((float) $installment->fresh()->saldo_pendiente)->toBeLessThan((float) $installment->monto);
    $this->assertDatabaseHas('pagos', [
        'concepto' => 'Pago a cuenta de cuota 1 · Plan Mensual',
    ]);
});

test('cobra a cuenta con dos métodos de pago', function () {
    $yape = PaymentMethod::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Yape',
        'codigo' => 'YAPE-TEST',
    ]);

    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    app(CollectEnrollmentPaymentAction::class)->execute($enrollment, [
        'monto' => 40,
        'metodos' => [
            ['payment_method_id' => $this->paymentMethod->id, 'monto' => 25],
            ['payment_method_id' => $yape->id, 'monto' => 15],
        ],
        'user_id' => $this->user->id,
    ]);

    $pago = Pago::query()->with('detalles')->first();

    expect((float) $enrollment->fresh()->saldo_pendiente)->toBe(60.0)
        ->and($pago->detalles)->toHaveCount(2)
        ->and((float) $pago->monto)->toBe(40.0)
        ->and($pago->payment_method_id)->toBe($this->paymentMethod->id)
        ->and($pago->concepto)->toBe('Pago a cuenta · Plan Mensual')
        ->and($pago->caja_id)->not->toBeNull();

    expect(CajaMovimiento::query()->where('categoria', CajaMovimiento::CATEGORIA_COBRO)->count())->toBe(2);
    $this->assertDatabaseHas('caja_movimientos', [
        'concepto' => 'Pago a cuenta · Plan Mensual · Efectivo',
        'monto' => '25.00',
        'payment_method_id' => $this->paymentMethod->id,
    ]);
    $this->assertDatabaseHas('caja_movimientos', [
        'concepto' => 'Pago a cuenta · Plan Mensual · Yape',
        'monto' => '15.00',
        'payment_method_id' => $yape->id,
    ]);
});

test('cobra cuota completa', function () {
    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'cuotas',
        'numero_cuotas' => 2,
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $installment = $enrollment->installmentPlan->installments->firstWhere('numero', 1);

    app(CollectEnrollmentPaymentAction::class)->execute($enrollment, [
        'monto' => $installment->saldo_pendiente,
        'payment_method_id' => $this->paymentMethod->id,
        'installment_id' => $installment->id,
        'user_id' => $this->user->id,
    ]);

    $this->assertDatabaseHas('pagos', [
        'concepto' => 'Pago de cuota 1 · Plan Mensual',
    ]);
});

test('rechaza cobro si la suma de métodos no coincide', function () {
    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $this->actingAs($this->user)->post(route('enrollments.collect-payment', $enrollment), [
        'monto' => 40,
        'metodos' => [
            ['payment_method_id' => $this->paymentMethod->id, 'monto' => 10],
        ],
    ])->assertSessionHasErrors('metodos');
});

test('rechaza cobro sin caja abierta', function () {
    $caja = app(CajaService::class)->obtenerCajaAbiertaPorUsuario();
    app(CajaService::class)->cerrarCaja($caja, ['saldo_contado' => 0]);

    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $this->from(route('enrollments.show', $enrollment))
        ->post(route('enrollments.collect-payment', $enrollment), [
            'monto' => 40,
            'payment_method_id' => $this->paymentMethod->id,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('caja');

    $this->assertDatabaseCount('pagos', 0);
});
