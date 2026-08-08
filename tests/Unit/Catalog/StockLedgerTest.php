<?php

use App\Domains\Catalog\Models\ProductoStockMovimiento;
use App\Domains\Catalog\Services\StockLedgerService;
use App\Domains\Operations\Models\Producto;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    $this->actingAs($this->user);
});

test('ledger mantiene trazabilidad entrada y salida', function () {
    $producto = Producto::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'stock_actual' => 0,
    ]);

    $ledger = app(StockLedgerService::class);
    $ledger->registrarEntrada($producto, 20, 'Compra');
    $ledger->registrarSalida($producto->fresh(), 5, 'Venta');

    expect($producto->fresh()->stock_actual)->toBe(15)
        ->and(ProductoStockMovimiento::query()->count())->toBe(2);
});

test('salida falla con stock insuficiente', function () {
    $producto = Producto::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'stock_actual' => 2,
    ]);

    app(StockLedgerService::class)->registrarSalida($producto, 5, 'Test');
})->throws(InvalidArgumentException::class);
