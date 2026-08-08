<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Clients\Services\EnrollmentStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ActsWithSucursal;

uses(RefreshDatabase::class);

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    session(['sucursal_id' => $this->sucursal->id]);
});

test('debt resolver suma contado y cuotas sin doble conteo', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 100]);

    app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'cuotas',
        'numero_cuotas' => 2,
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    expect(app(DebtResolver::class)->totalForCliente($cliente))->toBe('100.00');
});

test('enrollment status service marca vencido por fecha', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 80, 'duracion_dias' => 1]);

    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
        'fecha_inicio' => now()->subDays(10)->toDateString(),
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    app(EnrollmentStatusService::class)->syncStatus($enrollment->fresh());

    expect($enrollment->fresh()->estado)->toBe('vencido');
});
