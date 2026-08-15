<?php

use App\Domains\Catalog\Models\ProductoStockMovimiento;
use App\Domains\Catalog\Services\StockLedgerService;
use App\Domains\Operations\Models\Producto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

test('crea producto con imagen', function () {
    Storage::fake('public');

    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    $file = UploadedFile::fake()->createWithContent('proteina.png', $png);

    $this->from(route('catalog.products.index'))
        ->post(route('catalog.products.store'), [
            'codigo' => 'PRD-IMG',
            'nombre' => 'Proteína',
            'precio_venta' => 50,
            'stock_actual' => 10,
            'stock_minimo' => 2,
            'estado' => 'activo',
            'imagen' => $file,
        ])
        ->assertRedirect(route('catalog.products.index'));

    $producto = Producto::query()->where('codigo', 'PRD-IMG')->first();

    expect($producto)->not->toBeNull()
        ->and($producto->imagen_path)->not->toBeNull()
        ->and($producto->imagen_url)->toContain('/storage/');

    Storage::disk('public')->assertExists($producto->imagen_path);
});
