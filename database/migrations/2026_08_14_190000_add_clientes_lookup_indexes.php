<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->index(['sucursal_id', 'codigo_cliente'], 'clientes_sucursal_codigo_index');
            $table->index(['sucursal_id', 'nombres'], 'clientes_sucursal_nombres_index');
            $table->index(['sucursal_id', 'apellidos'], 'clientes_sucursal_apellidos_index');
            $table->index(['sucursal_id', 'numero_documento'], 'clientes_sucursal_documento_index');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropIndex('clientes_sucursal_codigo_index');
            $table->dropIndex('clientes_sucursal_nombres_index');
            $table->dropIndex('clientes_sucursal_apellidos_index');
            $table->dropIndex('clientes_sucursal_documento_index');
        });
    }
};
