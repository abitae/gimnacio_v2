<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class LegacyV1Schema
{
    public static function bootConnection(): void
    {
        if (extension_loaded('pdo_sqlite')) {
            $path = storage_path('framework/testing-v1-'.getmypid().'.sqlite');

            if (file_exists($path)) {
                unlink($path);
            }

            touch($path);

            config([
                'database.connections.v1' => array_merge(
                    config('database.connections.sqlite'),
                    ['database' => $path],
                ),
            ]);

            return;
        }

        $dbName = 'gimnacio_v1_test_'.getmypid();
        $mysql = config('database.connections.mysql');

        DB::connection('mysql')->statement(
            "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );

        config([
            'database.connections.v1' => array_merge($mysql, ['database' => $dbName]),
        ]);
    }

    public static function create(): void
    {
        $schema = Schema::connection('v1');

        $schema->dropIfExists('rentals');
        $schema->dropIfExists('rentable_spaces');
        $schema->dropIfExists('crm_leads');
        $schema->dropIfExists('asistencias');
        $schema->dropIfExists('venta_items');
        $schema->dropIfExists('ventas');
        $schema->dropIfExists('cajas');
        $schema->dropIfExists('productos');
        $schema->dropIfExists('enrollment_installments');
        $schema->dropIfExists('enrollment_installment_plans');
        $schema->dropIfExists('cliente_matriculas');
        $schema->dropIfExists('clientes');
        $schema->dropIfExists('membresias');
        $schema->dropIfExists('clases');

        $schema->create('clientes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->default(1);
            $table->string('tipo_documento', 10)->default('DNI');
            $table->string('numero_documento', 20);
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->string('email')->nullable();
            $table->string('telefono', 20)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('sexo')->nullable();
            $table->text('direccion')->nullable();
            $table->string('estado_cliente')->default('activo');
            $table->string('foto')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('origen')->nullable();
            $table->timestamps();
        });

        $schema->create('membresias', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->nullable();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('duracion_dias')->default(30);
            $table->decimal('precio', 12, 2);
            $table->boolean('acceso_ilimitado')->default(true);
            $table->string('estado')->default('activa');
            $table->timestamps();
        });

        $schema->create('clases', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->nullable();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('sesiones')->nullable();
            $table->decimal('precio', 12, 2);
            $table->string('estado')->default('activo');
            $table->timestamps();
        });

        $schema->create('cliente_matriculas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->default(1);
            $table->unsignedBigInteger('cliente_id');
            $table->string('tipo')->default('membresia');
            $table->unsignedBigInteger('membresia_id')->nullable();
            $table->unsignedBigInteger('clase_id')->nullable();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->string('estado')->default('activa');
            $table->decimal('precio_lista', 12, 2);
            $table->decimal('descuento_monto', 12, 2)->default(0);
            $table->decimal('precio_final', 12, 2);
            $table->string('modalidad_pago')->default('contado');
            $table->unsignedBigInteger('asesor_id')->nullable();
            $table->text('motivo_cancelacion')->nullable();
            $table->timestamps();
        });

        $schema->create('enrollment_installment_plans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cliente_matricula_id');
            $table->decimal('monto_total', 12, 2);
            $table->unsignedSmallInteger('numero_cuotas');
            $table->decimal('monto_cuota', 12, 2)->default(0);
            $table->string('frecuencia')->default('mensual');
            $table->date('fecha_inicio');
            $table->timestamps();
        });

        $schema->create('enrollment_installments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('enrollment_installment_plan_id');
            $table->unsignedBigInteger('cliente_matricula_id')->nullable();
            $table->unsignedSmallInteger('numero_cuota');
            $table->decimal('monto', 12, 2);
            $table->decimal('monto_pagado', 12, 2)->default(0);
            $table->date('fecha_vencimiento');
            $table->string('estado')->default('pendiente');
            $table->timestamps();
        });

        $schema->create('productos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->default(1);
            $table->string('codigo', 50);
            $table->string('nombre', 150);
            $table->decimal('precio_venta', 12, 2)->default(0);
            $table->unsignedInteger('stock_actual')->default(0);
            $table->string('estado')->default('activo');
            $table->timestamps();
        });

        $schema->create('cajas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->default(1);
            $table->unsignedBigInteger('usuario_id')->default(1);
            $table->decimal('saldo_inicial', 12, 2)->default(0);
            $table->timestamp('fecha_apertura')->nullable();
            $table->timestamp('fecha_cierre')->nullable();
            $table->string('estado')->default('cerrada');
            $table->timestamps();
        });

        $schema->create('ventas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->default(1);
            $table->string('numero_venta', 30);
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->unsignedBigInteger('caja_id');
            $table->unsignedBigInteger('usuario_id')->default(1);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->boolean('es_credito')->default(false);
            $table->string('estado')->default('completada');
            $table->timestamp('fecha_venta')->nullable();
            $table->timestamps();
        });

        $schema->create('venta_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('venta_id');
            $table->unsignedBigInteger('producto_id')->nullable();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('nombre_item', 150)->nullable();
            $table->unsignedInteger('cantidad')->default(1);
            $table->decimal('precio_unitario', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->timestamps();
        });

        $schema->create('asistencias', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->default(1);
            $table->unsignedBigInteger('cliente_id');
            $table->unsignedBigInteger('cliente_matricula_id')->nullable();
            $table->timestamp('fecha_hora_ingreso');
            $table->timestamp('fecha_hora_salida')->nullable();
            $table->string('origen')->default('manual');
            $table->timestamps();
        });

        $schema->create('crm_leads', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->default(1);
            $table->string('codigo', 30)->nullable();
            $table->string('nombres', 100)->nullable();
            $table->string('apellidos', 100)->nullable();
            $table->string('telefono', 20)->default('000000000');
            $table->string('estado')->default('nuevo');
            $table->unsignedBigInteger('stage_id')->nullable();
            $table->timestamps();
        });

        $schema->create('rentable_spaces', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->default(1);
            $table->string('nombre');
            $table->string('tipo', 40)->default('otro');
            $table->decimal('precio', 12, 2)->nullable();
            $table->string('estado')->default('activo');
            $table->timestamps();
        });

        $schema->create('rentals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sucursal_id')->default(1);
            $table->unsignedBigInteger('rentable_space_id');
            $table->unsignedBigInteger('cliente_id')->nullable();
            $table->date('fecha');
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->decimal('precio', 12, 2)->default(0);
            $table->string('estado')->default('reservado');
            $table->timestamps();
        });
    }

    public static function teardown(): void
    {
        $connection = config('database.connections.v1');

        if (! is_array($connection)) {
            return;
        }

        $database = $connection['database'] ?? null;

        if (is_string($database) && str_contains($database, 'testing-v1-') && file_exists($database)) {
            unlink($database);

            return;
        }

        if (is_string($database) && str_starts_with($database, 'gimnacio_v1_test_')) {
            DB::connection('mysql')->statement("DROP DATABASE IF EXISTS `{$database}`");
        }
    }
}
