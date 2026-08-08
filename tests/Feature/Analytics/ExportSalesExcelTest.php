<?php

use App\Domains\Analytics\Exports\SalesExport;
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
        'precio_venta' => 30,
        'stock_actual' => 5,
    ]);
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
});

test('sales export genera csv descargable', function () {
    app(PosSaleOrchestrator::class)->completeSale([
        'items' => [
            ['tipo' => 'producto', 'id' => $this->producto->id, 'cantidad' => 1],
        ],
        'payment_method_id' => $this->paymentMethod->id,
    ]);

    $response = app(SalesExport::class)->download([
        'sucursal_id' => $this->sucursal->id,
        'from' => null,
        'to' => null,
    ]);

    expect($response->headers->get('content-type'))->toContain('text/csv')
        ->and($response->headers->get('content-disposition'))->toContain('ventas-');
});
