<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->unsignedBigInteger('caja_id')->nullable();
            $table->decimal('monto', 12, 2);
            $table->string('moneda', 3)->default('PEN');
            $table->nullableMorphs('pagable');
            $table->string('concepto');
            $table->string('referencia')->nullable();
            $table->dateTime('paid_at');
            $table->unsignedBigInteger('v1_id')->nullable()->unique();
            $table->timestamps();

            $table->index(['cliente_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
