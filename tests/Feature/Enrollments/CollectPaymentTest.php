<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CollectEnrollmentPaymentAction;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Models\PaymentMethod;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    $this->cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->paymentMethod = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->membresia = Membresia::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'precio' => 100,
    ]);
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

    app(CollectEnrollmentPaymentAction::class)->execute($enrollment, [
        'monto' => 40,
        'payment_method_id' => $this->paymentMethod->id,
        'user_id' => $this->user->id,
    ]);

    expect((float) $enrollment->fresh()->saldo_pendiente)->toBe(60.0);
    $this->assertDatabaseCount('pagos', 1);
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

    $this->actingAs($this->user)->post(route('enrollments.collect-payment', $enrollment), [
        'monto' => 25,
        'payment_method_id' => $this->paymentMethod->id,
        'installment_id' => $installment->id,
    ])->assertRedirect();

    expect((float) $installment->fresh()->saldo_pendiente)->toBeLessThan((float) $installment->monto);
});
