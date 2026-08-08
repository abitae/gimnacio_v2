<?php

use App\Domains\Clients\Models\Enrollment;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\ActsWithSucursal;
use Tests\Support\LegacyV1Schema;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    LegacyV1Schema::bootConnection();
    LegacyV1Schema::create();
});

afterEach(function () {
    LegacyV1Schema::teardown();
});

test('dry run no escribe enrollments', function () {
    DB::connection('v1')->table('clientes')->insert([
        'id' => 1,
        'sucursal_id' => $this->sucursal->id,
        'tipo_documento' => 'DNI',
        'numero_documento' => '99999999',
        'nombres' => 'Legacy',
        'apellidos' => 'Cliente',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('membresias')->insert([
        'id' => 1,
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Legacy Plan',
        'duracion_dias' => 30,
        'precio' => 100,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('cliente_matriculas')->insert([
        'id' => 10,
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => 1,
        'tipo' => 'membresia',
        'membresia_id' => 1,
        'fecha_inicio' => now()->toDateString(),
        'fecha_fin' => now()->addDays(30)->toDateString(),
        'estado' => 'activa',
        'precio_lista' => 100,
        'descuento_monto' => 0,
        'precio_final' => 100,
        'modalidad_pago' => 'contado',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Artisan::call('migrate:v1:clients');
    Artisan::call('migrate:v1:catalog');
    Artisan::call('migrate:v1:enrollments', ['--dry-run' => true]);

    expect(Enrollment::withoutGlobalScopes()->count())->toBe(0);
});

test('migración idempotente por v1_id', function () {
    DB::connection('v1')->table('clientes')->insert([
        'id' => 2,
        'sucursal_id' => $this->sucursal->id,
        'tipo_documento' => 'DNI',
        'numero_documento' => '88888888',
        'nombres' => 'Ana',
        'apellidos' => 'Legacy',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('membresias')->insert([
        'id' => 2,
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Plan Legacy',
        'duracion_dias' => 30,
        'precio' => 150,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('cliente_matriculas')->insert([
        'id' => 20,
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => 2,
        'tipo' => 'membresia',
        'membresia_id' => 2,
        'fecha_inicio' => now()->toDateString(),
        'fecha_fin' => now()->addDays(30)->toDateString(),
        'estado' => 'activa',
        'precio_lista' => 150,
        'descuento_monto' => 0,
        'precio_final' => 150,
        'modalidad_pago' => 'contado',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Artisan::call('migrate:v1:clients');
    Artisan::call('migrate:v1:catalog');
    Artisan::call('migrate:v1:enrollments');
    Artisan::call('migrate:v1:enrollments');

    $enrollment = Enrollment::withoutGlobalScopes()->where('v1_id', 20)->first();

    expect($enrollment)->not->toBeNull()
        ->and((float) $enrollment->total)->toBe(150.0)
        ->and(Enrollment::withoutGlobalScopes()->where('v1_id', 20)->count())->toBe(1);
});

test('migra cuotas legacy a installments', function () {
    DB::connection('v1')->table('clientes')->insert([
        'id' => 3,
        'sucursal_id' => $this->sucursal->id,
        'tipo_documento' => 'DNI',
        'numero_documento' => '77777777',
        'nombres' => 'Cuotas',
        'apellidos' => 'Legacy',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('membresias')->insert([
        'id' => 3,
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Cuotas Plan',
        'duracion_dias' => 30,
        'precio' => 200,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('cliente_matriculas')->insert([
        'id' => 30,
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => 3,
        'tipo' => 'membresia',
        'membresia_id' => 3,
        'fecha_inicio' => now()->toDateString(),
        'estado' => 'activa',
        'precio_lista' => 200,
        'descuento_monto' => 0,
        'precio_final' => 200,
        'modalidad_pago' => 'cuotas',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('enrollment_installment_plans')->insert([
        'id' => 1,
        'cliente_matricula_id' => 30,
        'monto_total' => 200,
        'numero_cuotas' => 2,
        'monto_cuota' => 100,
        'frecuencia' => 'mensual',
        'fecha_inicio' => now()->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('enrollment_installments')->insert([
        [
            'enrollment_installment_plan_id' => 1,
            'cliente_matricula_id' => 30,
            'numero_cuota' => 1,
            'monto' => 100,
            'monto_pagado' => 0,
            'fecha_vencimiento' => now()->toDateString(),
            'estado' => 'pendiente',
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'enrollment_installment_plan_id' => 1,
            'cliente_matricula_id' => 30,
            'numero_cuota' => 2,
            'monto' => 100,
            'monto_pagado' => 50,
            'fecha_vencimiento' => now()->addMonth()->toDateString(),
            'estado' => 'parcial',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    Artisan::call('migrate:v1:clients');
    Artisan::call('migrate:v1:catalog');
    Artisan::call('migrate:v1:enrollments');

    $enrollment = Enrollment::withoutGlobalScopes()->where('v1_id', 30)->first();

    expect($enrollment->installmentPlan->installments)->toHaveCount(2)
        ->and((float) $enrollment->saldo_pendiente)->toBe(150.0);
});
