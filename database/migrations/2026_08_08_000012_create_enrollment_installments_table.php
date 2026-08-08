<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollment_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('enrollment_installment_plans')->cascadeOnDelete();
            $table->unsignedSmallInteger('numero');
            $table->date('fecha_vencimiento');
            $table->decimal('monto', 12, 2);
            $table->decimal('saldo_pendiente', 12, 2);
            $table->enum('estado', ['pendiente', 'parcial', 'pagada', 'cancelada'])->default('pendiente');
            $table->timestamps();

            $table->unique(['plan_id', 'numero']);
            $table->index(['fecha_vencimiento', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_installments');
    }
};
