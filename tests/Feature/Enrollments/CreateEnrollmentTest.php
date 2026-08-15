<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Clients\Models\Pago;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Shared\Models\PaymentMethod;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    $this->cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->membresia = Membresia::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'duracion_dias' => 30,
        'precio' => 100,
    ]);
});

test('crea enrollment contado con saldo total', function () {
    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    expect($enrollment->modalidad_pago)->toBe('contado')
        ->and((float) $enrollment->saldo_pendiente)->toBe(100.0)
        ->and($enrollment->fecha_fin?->toDateString())->toBe(now()->addDays(30)->toDateString());
});

test('crea enrollment cuotas con plan e installments', function () {
    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'cuotas',
        'numero_cuotas' => 3,
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    expect($enrollment->usesInstallments())->toBeTrue()
        ->and($enrollment->installmentPlan)->not->toBeNull()
        ->and($enrollment->installmentPlan->installments)->toHaveCount(3)
        ->and((float) $enrollment->saldo_pendiente)->toBe(100.0);

    $sumInstallments = $enrollment->installmentPlan->installments->sum(fn (EnrollmentInstallment $i) => (float) $i->saldo_pendiente);
    expect($sumInstallments)->toBe(100.0);
});

test('registra enrollment vía http', function () {
    $response = $this->actingAs($this->user)->post(route('enrollments.store'), [
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
    ]);

    $response->assertRedirect();
    expect(Enrollment::count())->toBe(1);
});

test('registra enrollment en dos cuotas vía http', function () {
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
    $metodo = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $response = $this->actingAs($this->user)->post(route('enrollments.store'), [
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'cuotas',
        'numero_cuotas' => 2,
        'monto_inicial' => 40,
        'metodos' => [
            ['payment_method_id' => $metodo->id, 'monto' => 40],
        ],
    ]);

    $response->assertRedirect()
        ->assertInertiaFlash('pago_ticket');

    $enrollment = Enrollment::query()->first();
    $cuotas = $enrollment->installmentPlan?->installments->sortBy('numero')->values();

    expect($enrollment)->not->toBeNull()
        ->and($enrollment->modalidad_pago)->toBe('cuotas')
        ->and($cuotas)->toHaveCount(2)
        ->and((float) $cuotas[0]->monto)->toBe(40.0)
        ->and($cuotas[0]->estado)->toBe('pagada')
        ->and((float) $cuotas[1]->saldo_pendiente)->toBe(60.0)
        ->and((float) $enrollment->fresh()->saldo_pendiente)->toBe(60.0);

    $pago = Pago::query()->first();
    expect($pago)->not->toBeNull()
        ->and((float) $pago->monto)->toBe(40.0)
        ->and($pago->detalles)->toHaveCount(1)
        ->and($pago->concepto)->toBe('Pago inicial · cuota 1 · '.$this->membresia->nombre);
});

test('rechaza cuotas con menos de dos cuotas', function () {
    $this->actingAs($this->user)
        ->post(route('enrollments.store'), [
            'cliente_id' => $this->cliente->id,
            'plan_type' => 'membresia',
            'membresia_id' => $this->membresia->id,
            'modalidad_pago' => 'cuotas',
            'numero_cuotas' => 1,
        ])
        ->assertSessionHasErrors('numero_cuotas');
});

test('rechaza cuotas sin monto inicial', function () {
    $this->actingAs($this->user)
        ->post(route('enrollments.store'), [
            'cliente_id' => $this->cliente->id,
            'plan_type' => 'membresia',
            'membresia_id' => $this->membresia->id,
            'modalidad_pago' => 'cuotas',
            'numero_cuotas' => 2,
        ])
        ->assertSessionHasErrors('monto_inicial');
});

test('crea enrollment contado con abono inicial', function () {
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
    $metodo = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
        'monto_inicial' => 30,
        'metodos' => [
            ['payment_method_id' => $metodo->id, 'monto' => 30],
        ],
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    expect((float) $enrollment->saldo_pendiente)->toBe(70.0)
        ->and(Pago::query()->count())->toBe(1);
});

test('crea enrollment cuotas cobrando la primera con varios métodos', function () {
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
    $efectivo = PaymentMethod::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Efectivo',
        'codigo' => 'EFECTIVO',
    ]);
    $yape = PaymentMethod::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Yape',
        'codigo' => 'YAPE',
    ]);

    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'cuotas',
        'numero_cuotas' => 3,
        'monto_inicial' => 40,
        'metodos' => [
            ['payment_method_id' => $efectivo->id, 'monto' => 25],
            ['payment_method_id' => $yape->id, 'monto' => 15],
        ],
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $cuotas = $enrollment->installmentPlan->installments->sortBy('numero')->values();
    $pago = Pago::query()->with('detalles')->first();

    expect($cuotas[0]->estado)->toBe('pagada')
        ->and((float) $cuotas[0]->monto)->toBe(40.0)
        ->and((float) $cuotas[1]->monto)->toBe(30.0)
        ->and((float) $cuotas[2]->monto)->toBe(30.0)
        ->and((float) $enrollment->saldo_pendiente)->toBe(60.0)
        ->and($pago->detalles)->toHaveCount(2)
        ->and((float) $pago->monto)->toBe(40.0);
});

test('rechaza alta con monto inicial si no hay caja abierta', function () {
    $metodo = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $this->from(route('enrollments.index'))
        ->post(route('enrollments.store'), [
            'cliente_id' => $this->cliente->id,
            'plan_type' => 'membresia',
            'membresia_id' => $this->membresia->id,
            'modalidad_pago' => 'cuotas',
            'numero_cuotas' => 2,
            'monto_inicial' => 40,
            'metodos' => [
                ['payment_method_id' => $metodo->id, 'monto' => 40],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('caja');

    expect(Enrollment::count())->toBe(0)
        ->and(Pago::count())->toBe(0);
});
