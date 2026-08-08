<?php

use App\Domains\Analytics\Services\SalesReportService;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Operations\Services\PosSaleOrchestrator;
use App\Domains\Shared\Models\PaymentMethod;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    session(['sucursal_id' => $this->sucursal->id]);
    $this->paymentMethod = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->producto = Producto::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'precio_venta' => 25,
        'stock_actual' => 10,
    ]);
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
});

test('sales report resume totales de ventas completadas', function () {
    app(PosSaleOrchestrator::class)->completeSale([
        'items' => [
            ['tipo' => 'producto', 'id' => $this->producto->id, 'cantidad' => 2],
        ],
        'payment_method_id' => $this->paymentMethod->id,
    ]);

    $report = app(SalesReportService::class)->report([
        'sucursal_id' => $this->sucursal->id,
        'from' => null,
        'to' => null,
    ]);

    expect($report['summary']['cantidad'])->toBe(1)
        ->and($report['summary']['total_ventas'])->toBe('50.00')
        ->and($report['rows'])->toHaveCount(1);
});
