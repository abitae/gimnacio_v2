<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->enum('tipo_documento', ['dni', 'ce', 'pasaporte']);
            $table->unsignedBigInteger('codigo_cliente')->unique();
            $table->unsignedBigInteger('biotime_id')->nullable();
            $table->string('numero_documento', 20);
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->string('email')->nullable();
            $table->string('telefono', 20)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->enum('sexo', ['masculino', 'femenino'])->nullable();
            $table->text('direccion')->nullable();
            $table->enum('estado', ['activo', 'inactivo', 'moroso'])->default('activo');
            $table->string('foto_path')->nullable();
            $table->text('notas')->nullable();
            $table->string('origen')->nullable();
            $table->unsignedBigInteger('lead_origen_id')->nullable();
            $table->foreignId('vendedor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('nutricionista_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('v1_id')->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['sucursal_id', 'tipo_documento', 'numero_documento']);
            $table->unique(['sucursal_id', 'biotime_id'], 'clientes_sucursal_biotime_unique');
            $table->index(['sucursal_id', 'vendedor_id']);
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
