<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\EnrollmentStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ActsWithSucursal;

uses(RefreshDatabase::class);

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    session(['sucursal_id' => $this->sucursal->id]);
});

test('calcula fecha fin según duracion de membresía', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'duracion_dias' => 45,
        'precio' => 200,
    ]);

    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'fecha_inicio' => '2026-01-01',
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    expect($enrollment->fecha_fin?->toDateString())->toBe('2026-02-15');
});

test('congela otras membresías activas al crear una nueva activa', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 100]);

    $anterior = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    expect($anterior->fresh()->estado)->toBe('congelado');
});

test('sync status no altera cancelados', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 50]);

    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'cancelado',
        'sucursal_id' => $this->sucursal->id,
    ]);

    app(EnrollmentStatusService::class)->syncStatus($enrollment);

    expect($enrollment->fresh()->estado)->toBe('cancelado');
});
