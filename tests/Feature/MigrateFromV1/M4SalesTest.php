<?php

use App\Domains\Operations\Models\Caja;
use App\Domains\Operations\Models\Venta;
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

test('m4 migra cajas y ventas legacy', function () {
    DB::connection('v1')->table('cajas')->insert([
        'id' => 1,
        'sucursal_id' => $this->sucursal->id,
        'usuario_id' => $this->user->id,
        'saldo_inicial' => 0,
        'fecha_apertura' => now(),
        'estado' => 'cerrada',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('ventas')->insert([
        'id' => 1,
        'sucursal_id' => $this->sucursal->id,
        'numero_venta' => 'V-001',
        'caja_id' => 1,
        'usuario_id' => $this->user->id,
        'subtotal' => 50,
        'total' => 50,
        'fecha_venta' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('venta_items')->insert([
        'venta_id' => 1,
        'producto_id' => 1,
        'item_id' => 1,
        'nombre_item' => 'Item legacy',
        'cantidad' => 1,
        'precio_unitario' => 50,
        'subtotal' => 50,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Artisan::call('migrate:v1:operations');

    expect(Caja::withoutGlobalScopes()->count())->toBe(1)
        ->and(Venta::withoutGlobalScopes()->count())->toBe(1)
        ->and(Venta::withoutGlobalScopes()->first()->numero_venta)->toBe('V-001');
});
