<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    session(['sucursal_id' => $this->sucursal->id]);
});

test('deuda_total del cliente coincide con DebtResolver', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 120]);

    app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $resolver = app(DebtResolver::class);

    expect($cliente->fresh()->deuda_total)->toBe($resolver->totalForCliente($cliente));
});

test('excluye enrollments cancelados del resolver', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 50]);

    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $enrollment->update(['estado' => 'cancelado']);

    expect(app(DebtResolver::class)->totalForCliente($cliente))->toBe('0.00');
});
