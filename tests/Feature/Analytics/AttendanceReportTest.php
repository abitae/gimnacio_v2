<?php

use App\Domains\Analytics\Services\AttendanceReportService;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Operations\Services\CheckingService;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    session(['sucursal_id' => $this->sucursal->id]);
});

test('attendance report agrupa ingresos por día', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id]);

    app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    app(CheckingService::class)->registrarIngreso($cliente);

    $report = app(AttendanceReportService::class)->report([
        'sucursal_id' => $this->sucursal->id,
        'from' => now()->toDateString(),
        'to' => now()->toDateString(),
    ]);

    expect($report['summary']['total_ingresos'])->toBe(1)
        ->and($report['rows'])->not->toBeEmpty();
});
