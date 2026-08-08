<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Operations\Models\ClientDebt;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    session(['sucursal_id' => $this->sucursal->id]);
});

test('paridad deuda enrollment cuotas mas client debt', function () {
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

    ClientDebt::create([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'monto_total' => 30,
        'monto_pagado' => 0,
        'saldo_pendiente' => 30,
        'estado' => 'pendiente',
    ]);

    expect(app(DebtResolver::class)->totalForCliente($cliente))->toBe('130.00');
});
