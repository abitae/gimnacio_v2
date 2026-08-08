<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Operations\Services\CheckingService;
use App\Domains\Operations\Services\EnrollmentAccessService;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    session(['sucursal_id' => $this->sucursal->id]);
    $this->cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id]);
});

test('enrollment access service encuentra matricula activa', function () {
    app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $enrollment = app(EnrollmentAccessService::class)->resolveActiveEnrollment($this->cliente);

    expect($enrollment)->not->toBeNull();
});

test('checking rechaza ingreso sin enrollment activo', function () {
    expect(fn () => app(CheckingService::class)->registrarIngreso($this->cliente))
        ->toThrow(InvalidArgumentException::class);
});

test('checking registra ingreso y salida', function () {
    app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $result = app(CheckingService::class)->registrarIngreso($this->cliente);
    $salida = app(CheckingService::class)->registrarSalida($result['asistencia']);

    expect($salida->fecha_hora_salida)->not->toBeNull();
});
