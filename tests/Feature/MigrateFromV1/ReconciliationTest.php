<?php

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

function seedV1ReconcileFixture(int $sucursalId, int $userId): void
{
    DB::connection('v1')->table('clientes')->insert([
        'id' => 1,
        'sucursal_id' => $sucursalId,
        'tipo_documento' => 'DNI',
        'numero_documento' => '11111111',
        'nombres' => 'Recon',
        'apellidos' => 'Cliente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('membresias')->insert([
        'id' => 1,
        'sucursal_id' => $sucursalId,
        'nombre' => 'Plan',
        'precio' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('cliente_matriculas')->insert([
        'id' => 1,
        'sucursal_id' => $sucursalId,
        'cliente_id' => 1,
        'tipo' => 'membresia',
        'membresia_id' => 1,
        'fecha_inicio' => now()->toDateString(),
        'estado' => 'activa',
        'precio_lista' => 100,
        'descuento_monto' => 0,
        'precio_final' => 100,
        'modalidad_pago' => 'contado',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('productos')->insert([
        'id' => 1,
        'sucursal_id' => $sucursalId,
        'codigo' => 'P1',
        'nombre' => 'Prod',
        'precio_venta' => 10,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('cajas')->insert([
        'id' => 1,
        'sucursal_id' => $sucursalId,
        'usuario_id' => $userId,
        'saldo_inicial' => 0,
        'fecha_apertura' => now(),
        'estado' => 'cerrada',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('ventas')->insert([
        'id' => 1,
        'sucursal_id' => $sucursalId,
        'numero_venta' => 'V1',
        'caja_id' => 1,
        'usuario_id' => $userId,
        'subtotal' => 10,
        'total' => 10,
        'fecha_venta' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('asistencias')->insert([
        'id' => 1,
        'sucursal_id' => $sucursalId,
        'cliente_id' => 1,
        'fecha_hora_ingreso' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

test('reconcile pasa cuando conteos v1 y v2 coinciden', function () {
    seedV1ReconcileFixture($this->sucursal->id, $this->user->id);

    Artisan::call('migrate:v1:clients');
    Artisan::call('migrate:v1:catalog');
    Artisan::call('migrate:v1:enrollments');
    Artisan::call('migrate:v1:operations');
    Artisan::call('migrate:v1:attendance');

    expect(Artisan::call('migrate:v1:reconcile'))->toBe(0);
});

test('reconcile falla con exit code distinto de cero si hay mismatch', function () {
    seedV1ReconcileFixture($this->sucursal->id, $this->user->id);

    Artisan::call('migrate:v1:clients');
    Artisan::call('migrate:v1:catalog');
    Artisan::call('migrate:v1:enrollments');

    expect(Artisan::call('migrate:v1:reconcile'))->toBe(1);
});
