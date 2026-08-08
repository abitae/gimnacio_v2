<?php

use App\Domains\Analytics\Services\DebtReportService;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    session(['sucursal_id' => $this->sucursal->id]);
});

test('debt report usa DebtResolver para totales', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 80]);

    app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $report = app(DebtReportService::class)->report([
        'sucursal_id' => $this->sucursal->id,
        'from' => null,
        'to' => null,
    ]);

    $expected = app(DebtResolver::class)->totalForCliente($cliente);

    expect($report['summary']['total_deuda'])->toBe($expected)
        ->and($report['summary']['clientes_con_deuda'])->toBe(1);
});
