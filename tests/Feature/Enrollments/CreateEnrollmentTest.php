<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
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
