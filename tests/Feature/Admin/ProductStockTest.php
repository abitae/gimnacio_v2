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

test('ajusta stock via endpoint', function () {
    $producto = Producto::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'stock_actual' => 5,
    ]);

    $this->from(route('catalog.products.index'))
        ->post(route('catalog.products.stock', $producto), [
            'stock_nuevo' => 10,
            'motivo' => 'Inventario inicial',
        ])
        ->assertRedirect(route('catalog.products.index'));

    expect($producto->fresh()->stock_actual)->toBe(10);
    expect(ProductoStockMovimiento::query()->where('producto_id', $producto->id)->count())->toBe(1);
});

test('ledger service registra salida', function () {
    $producto = Producto::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'stock_actual' => 10,
    ]);

    app(StockLedgerService::class)->registrarSalida($producto, 3, 'Test');

    expect($producto->fresh()->stock_actual)->toBe(7);
});
