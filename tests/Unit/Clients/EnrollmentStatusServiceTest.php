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

test('reactiva enrollment cuando fecha fin futura', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 90]);

    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'fecha_inicio' => now()->subDays(5)->toDateString(),
        'fecha_fin' => now()->addDays(10)->toDateString(),
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $enrollment->update(['estado' => 'vencido']);

    app(EnrollmentStatusService::class)->syncStatus($enrollment);

    expect($enrollment->fresh()->estado)->toBe('activo');
});
