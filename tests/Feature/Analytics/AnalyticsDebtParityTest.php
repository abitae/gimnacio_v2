<?php

use App\Domains\Analytics\Services\DebtReportService;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Operations\Services\PosSaleOrchestrator;
use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Shared\Support\Money;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    session(['sucursal_id' => $this->sucursal->id]);
});

test('total agregado del debt report coincide con suma DebtResolver por cliente', function () {
    $clienteA = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $clienteB = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'precio' => 60]);

    app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $clienteA->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    $paymentMethod = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $producto = Producto::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'precio_venta' => 15,
        'stock_actual' => 3,
    ]);
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);

    app(PosSaleOrchestrator::class)->completeSale([
        'cliente_id' => $clienteB->id,
        'items' => [
            ['tipo' => 'producto', 'id' => $producto->id, 'cantidad' => 1],
        ],
        'payment_method_id' => $paymentMethod->id,
        'es_credito' => true,
        'monto_inicial' => 0,
    ]);

    $resolver = app(DebtResolver::class);
    $expected = Money::add(
        $resolver->totalForCliente($clienteA),
        $resolver->totalForCliente($clienteB),
    );

    $report = app(DebtReportService::class)->report([
        'sucursal_id' => $this->sucursal->id,
        'from' => null,
        'to' => null,
    ]);

    expect($report['summary']['total_deuda'])->toBe($expected);
});
