<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentable_spaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->string('nombre');
            $table->string('tipo', 40)->default('otro');
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('capacidad')->nullable();
            $table->decimal('precio', 12, 2)->nullable();
            $table->string('estado', 20)->default('activo');
            $table->string('color_calendario', 20)->nullable();
            $table->unsignedBigInteger('v1_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sucursal_id', 'estado']);
        });

        Schema::create('rentable_space_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('rentable_space_id')->constrained('rentable_spaces')->cascadeOnDelete();
            $table->string('tipo_tarifa', 30)->default('por_hora');
            $table->string('nombre', 100)->nullable();
            $table->decimal('precio', 12, 2);
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->unsignedTinyInteger('dia_semana')->nullable();
            $table->date('fecha_especial')->nullable();
            $table->unsignedBigInteger('v1_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['rentable_space_id', 'tipo_tarifa']);
            $table->index('sucursal_id');
        });

        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('rentable_space_id')->constrained('rentable_spaces')->restrictOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->string('nombre_externo', 120)->nullable();
            $table->string('documento_externo', 30)->nullable();
            $table->date('fecha');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->decimal('precio', 12, 2);
            $table->string('estado', 20)->default('reservado');
            $table->decimal('descuento', 12, 2)->default(0);
            $table->foreignId('discount_coupon_id')->nullable()->constrained('discount_coupons')->nullOnDelete();
            $table->text('observaciones')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('v1_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sucursal_id', 'fecha']);
            $table->index(['rentable_space_id', 'fecha']);
            $table->index(['fecha', 'estado']);
        });

        Schema::create('rental_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained('rentals')->cascadeOnDelete();
            $table->decimal('monto', 12, 2);
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->string('numero_operacion', 60)->nullable();
            $table->string('entidad_financiera', 80)->nullable();
            $table->date('fecha_pago');
            $table->foreignId('caja_id')->nullable()->constrained('cajas')->nullOnDelete();
            $table->unsignedBigInteger('v1_id')->nullable()->unique();
            $table->timestamps();

            $table->index('rental_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_payments');
        Schema::dropIfExists('rentals');
        Schema::dropIfExists('rentable_space_rates');
        Schema::dropIfExists('rentable_spaces');
    }
};
