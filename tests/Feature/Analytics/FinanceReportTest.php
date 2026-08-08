<?php

use App\Domains\Analytics\Services\FinanceReportService;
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
        'precio_venta' => 40,
        'stock_actual' => 5,
    ]);
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
});

test('finance report incluye ventas al contado', function () {
    app(PosSaleOrchestrator::class)->completeSale([
        'items' => [
            ['tipo' => 'producto', 'id' => $this->producto->id, 'cantidad' => 1],
        ],
        'payment_method_id' => $this->paymentMethod->id,
    ]);

    $report = app(FinanceReportService::class)->report([
        'sucursal_id' => $this->sucursal->id,
        'from' => null,
        'to' => null,
    ]);

    expect($report['summary']['ingresos'])->toBe('40.00')
        ->and($report['rows'][0]['concepto'])->toBe('Ventas al contado');
});
