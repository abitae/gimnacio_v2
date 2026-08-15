<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CollectEnrollmentPaymentAction;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Pago;
use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Shared\Models\PaymentMethod;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    session(['sucursal_id' => $this->sucursal->id]);
    $this->paymentMethod = PaymentMethod::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Efectivo',
    ]);
    $this->cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->membresia = Membresia::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Plan Mensual',
        'precio' => 100,
    ]);
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
});

test('http cobro devuelve flash de ticket de pago', function () {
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
        ->assertInertiaFlash('pago_ticket');
});

test('endpoint ticket pdf de pago devuelve un pdf', function () {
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

    $response = $this->get(route('operations.caja.pagos.ticket', $pago));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF');
});

test('caja index expone referencia para reimprimir movimientos de pago', function () {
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

    $this->get(route('operations.caja.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Operations/Caja/Index')
            ->has('caja_abierta.movimientos')
            ->where('caja_abierta.movimientos', fn ($movimientos) => collect($movimientos)->contains(
                fn (array $movimiento): bool => $movimiento['referencia_tipo'] === Pago::class
                    && (int) $movimiento['referencia_id'] === $pago->id
                    && $movimiento['origen_modulo'] === CajaMovimiento::ORIGEN_MATRICULA
                    && ($movimiento['payment_method']['nombre'] ?? null) === 'Efectivo'
            ))
        );
});
