<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\EnrollmentInstallment;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Bus;

beforeEach(function () {
    Bus::fake();
    $this->seed(DatabaseSeeder::class);
});

test('el seeder cubre clientes con y sin deuda, cuotas pagadas y vencidas', function () {
    $porDocumento = Cliente::query()
        ->where('numero_documento', 'like', 'CLI-CENTRO-%')
        ->with(['enrollments.installmentPlan.installments'])
        ->get()
        ->keyBy('numero_documento');

    expect($porDocumento)->toHaveCount(14);

    $ana = $porDocumento['CLI-CENTRO-001'];
    expect((float) $ana->deuda_total)->toBe(0.0)
        ->and($ana->estado)->toBe('activo')
        ->and($ana->enrollments)->toHaveCount(1)
        ->and($ana->enrollments->first()->modalidad_pago)->toBe('contado')
        ->and($ana->enrollments->first()->estado)->toBe('activo')
        ->and($ana->pagos()->count())->toBeGreaterThan(0);

    $sofia = $porDocumento['CLI-CENTRO-003'];
    expect($sofia->enrollments)->toHaveCount(0)
        ->and((float) $sofia->deuda_total)->toBe(0.0)
        ->and($sofia->estado)->toBe('activo');

    $marco = $porDocumento['CLI-CENTRO-004'];
    expect((float) $marco->deuda_total)->toBeGreaterThan(0)
        ->and($marco->estado)->toBe('moroso')
        ->and($marco->enrollments->first()->modalidad_pago)->toBe('contado');

    $elena = $porDocumento['CLI-CENTRO-005'];
    $cuotasElena = $elena->enrollments->first()->installmentPlan->installments;
    expect($elena->estado)->toBe('moroso')
        ->and($cuotasElena)->toHaveCount(3)
        ->and($cuotasElena->every(fn (EnrollmentInstallment $cuota) => $cuota->estado === 'pendiente'))->toBeTrue()
        ->and($cuotasElena->every(fn (EnrollmentInstallment $cuota) => $cuota->fecha_vencimiento->lt(today())))->toBeTrue();

    $diego = $porDocumento['CLI-CENTRO-006'];
    $cuotasDiego = $diego->enrollments->first()->installmentPlan->installments->keyBy('numero');
    expect($cuotasDiego[1]->estado)->toBe('pagada')
        ->and((float) $cuotasDiego[2]->saldo_pendiente)->toBeGreaterThan(0)
        ->and($cuotasDiego[2]->fecha_vencimiento->lt(today()))->toBeTrue()
        ->and((float) $diego->deuda_total)->toBeGreaterThan(0)
        ->and($diego->estado)->toBe('moroso');

    $valeria = $porDocumento['CLI-CENTRO-007'];
    $cuotasValeria = $valeria->enrollments->first()->installmentPlan->installments;
    expect((float) $valeria->deuda_total)->toBe(0.0)
        ->and($valeria->estado)->toBe('activo')
        ->and($cuotasValeria->every(fn (EnrollmentInstallment $cuota) => $cuota->estado === 'pagada'))->toBeTrue();

    $camila = $porDocumento['CLI-CENTRO-008'];
    $primeraCamila = $camila->enrollments->first()->installmentPlan->installments->firstWhere('numero', 1);
    expect($primeraCamila?->estado)->toBe('parcial')
        ->and((float) $primeraCamila->saldo_pendiente)->toBeGreaterThan(0)
        ->and((float) $camila->deuda_total)->toBeGreaterThan(0);

    $roberto = $porDocumento['CLI-CENTRO-009'];
    expect($roberto->enrollments->first()->estado)->toBe('vencido')
        ->and((float) $roberto->deuda_total)->toBeGreaterThan(0)
        ->and($roberto->estado)->toBe('moroso');

    $patricia = $porDocumento['CLI-CENTRO-010'];
    expect($patricia->enrollments)->toHaveCount(2)
        ->and($patricia->enrollments->where('estado', 'congelado')->count())->toBe(1)
        ->and($patricia->enrollments->where('estado', 'activo')->count())->toBe(1)
        ->and((float) $patricia->deuda_total)->toBe(0.0);

    $jorge = $porDocumento['CLI-CENTRO-011'];
    expect($jorge->enrollments->first()->plan_type)->toBe('clase')
        ->and((float) $jorge->deuda_total)->toBe(0.0);

    $lucia = $porDocumento['CLI-CENTRO-012'];
    expect($lucia->enrollments->first()->plan_type)->toBe('clase')
        ->and((float) $lucia->deuda_total)->toBeGreaterThan(0)
        ->and($lucia->estado)->toBe('moroso');

    $andres = $porDocumento['CLI-CENTRO-013'];
    expect($andres->enrollments)->toHaveCount(0)
        ->and($andres->estado)->toBe('inactivo');

    $monica = $porDocumento['CLI-CENTRO-014'];
    expect((float) $monica->deuda_total)->toBe(0.0)
        ->and($monica->enrollments->first()->fecha_fin?->between(today(), today()->addDays(10)))->toBeTrue();

    $antes = Cliente::query()->count();
    $this->seed(DatabaseSeeder::class);
    expect(Cliente::query()->count())->toBe($antes);
});
