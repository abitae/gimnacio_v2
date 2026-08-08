<?php

use App\Domains\Operations\Models\Producto;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\ActsWithSucursal;
use Tests\Support\LegacyV1Schema;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    LegacyV1Schema::bootConnection();
    LegacyV1Schema::create();
});

afterEach(function () {
    LegacyV1Schema::teardown();
});

test('m3 migra productos legacy', function () {
    DB::connection('v1')->table('productos')->insert([
        'id' => 1,
        'sucursal_id' => $this->sucursal->id,
        'codigo' => 'P001',
        'nombre' => 'Proteína Legacy',
        'precio_venta' => 99.9,
        'stock_actual' => 12,
        'estado' => 'activo',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Artisan::call('migrate:v1:operations');

    $producto = Producto::withoutGlobalScopes()->find(1);

    expect($producto)->not->toBeNull()
        ->and($producto->nombre)->toBe('Proteína Legacy')
        ->and((float) $producto->precio_venta)->toBe(99.9);
});

test('m3 dry run no escribe productos', function () {
    DB::connection('v1')->table('productos')->insert([
        'id' => 2,
        'sucursal_id' => $this->sucursal->id,
        'codigo' => 'P002',
        'nombre' => 'Dry Run',
        'precio_venta' => 10,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Artisan::call('migrate:v1:operations', ['--dry-run' => true]);

    expect(Producto::withoutGlobalScopes()->count())->toBe(0);
});
