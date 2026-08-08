<?php

use App\Domains\Operations\Models\Asistencia;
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

test('m5 migra asistencias mapeando cliente v1_id', function () {
    DB::connection('v1')->table('clientes')->insert([
        'id' => 50,
        'sucursal_id' => $this->sucursal->id,
        'tipo_documento' => 'DNI',
        'numero_documento' => '12345678',
        'nombres' => 'Asistencia',
        'apellidos' => 'Legacy',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('asistencias')->insert([
        'id' => 1,
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => 50,
        'fecha_hora_ingreso' => now(),
        'origen' => 'manual',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Artisan::call('migrate:v1:clients');
    Artisan::call('migrate:v1:attendance');

    expect(Asistencia::withoutGlobalScopes()->count())->toBe(1);
});
