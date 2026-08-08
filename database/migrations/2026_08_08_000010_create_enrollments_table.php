<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->enum('plan_type', ['membresia', 'clase']);
            $table->unsignedBigInteger('plan_id');
            $table->foreignId('membresia_id')->nullable()->constrained('membresias')->nullOnDelete();
            $table->foreignId('clase_id')->nullable()->constrained('clases')->nullOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->decimal('precio', 12, 2);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->decimal('saldo_pendiente', 12, 2)->default(0);
            $table->enum('modalidad_pago', ['contado', 'cuotas']);
            $table->enum('estado', ['borrador', 'activo', 'vencido', 'congelado', 'cancelado'])->default('borrador');
            $table->foreignId('vendido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notas')->nullable();
            $table->unsignedBigInteger('v1_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['cliente_id', 'estado']);
            $table->index(['plan_type', 'plan_id']);
            $table->index('fecha_inicio');
            $table->index('fecha_fin');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
