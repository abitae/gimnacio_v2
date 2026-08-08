<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loss_reasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->nullable()->constrained('sucursales')->nullOnDelete();
            $table->string('nombre', 120);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index('sucursal_id');
        });

        Schema::create('crm_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->nullable()->constrained('sucursales')->nullOnDelete();
            $table->string('nombre', 80);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_won')->default(false);
            $table->boolean('is_lost')->default(false);
            $table->timestamps();

            $table->index(['sucursal_id', 'orden']);
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->nullable()->constrained('sucursales')->nullOnDelete();
            $table->string('nombre', 60);
            $table->string('color', 20)->nullable();
            $table->timestamps();

            $table->unique(['sucursal_id', 'nombre']);
        });

        Schema::create('crm_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->string('codigo', 30)->nullable()->unique();
            $table->enum('tipo_documento', ['dni', 'ce', 'pasaporte'])->nullable();
            $table->string('numero_documento', 20)->nullable();
            $table->string('nombres', 100)->nullable();
            $table->string('apellidos', 100)->nullable();
            $table->string('telefono', 20);
            $table->string('whatsapp', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('direccion')->nullable();
            $table->string('canal_origen', 60)->nullable();
            $table->string('sede', 80)->nullable();
            $table->string('interes_principal', 120)->nullable();
            $table->string('estado', 40)->default('nuevo');
            $table->foreignId('stage_id')->constrained('crm_stages')->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->foreignId('converted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('converted_at')->nullable();
            $table->dateTime('fecha_ultimo_contacto')->nullable();
            $table->text('notas')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sucursal_id', 'tipo_documento', 'numero_documento']);
            $table->index('telefono');
            $table->index('stage_id');
            $table->index('estado');
            $table->index('assigned_to');
            $table->index('cliente_id');
            $table->index('created_at');
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->foreign('lead_origen_id')
                ->references('id')
                ->on('crm_leads')
                ->nullOnDelete();
        });

        Schema::create('crm_deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('lead_id')->constrained('crm_leads')->cascadeOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->foreignId('membresia_id')->nullable()->constrained('membresias')->nullOnDelete();
            $table->decimal('precio_objetivo', 12, 2)->default(0);
            $table->decimal('descuento_sugerido', 12, 2)->default(0);
            $table->unsignedTinyInteger('probabilidad')->default(0);
            $table->date('fecha_estimada_cierre')->nullable();
            $table->string('estado', 20)->default('open');
            $table->text('motivo_interes')->nullable();
            $table->text('objeciones')->nullable();
            $table->foreignId('motivo_perdida_id')->nullable()->constrained('loss_reasons')->nullOnDelete();
            $table->text('notas')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sucursal_id', 'lead_id']);
            $table->index('cliente_id');
            $table->index('estado');
            $table->index('assigned_to');
        });

        Schema::create('crm_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->cascadeOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('deal_id')->nullable()->constrained('crm_deals')->nullOnDelete();
            $table->string('tipo', 30);
            $table->dateTime('fecha_hora');
            $table->string('resultado', 120)->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sucursal_id', 'lead_id']);
            $table->index('cliente_id');
            $table->index('deal_id');
            $table->index('tipo');
            $table->index('fecha_hora');
        });

        Schema::create('crm_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->cascadeOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('deal_id')->nullable()->constrained('crm_deals')->nullOnDelete();
            $table->string('tipo', 40);
            $table->dateTime('fecha_hora_programada');
            $table->string('prioridad', 20)->default('medium');
            $table->string('estado', 20)->default('pending');
            $table->dateTime('completed_at')->nullable();
            $table->foreignId('assigned_to')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sucursal_id', 'lead_id']);
            $table->index('cliente_id');
            $table->index('deal_id');
            $table->index('assigned_to');
            $table->index('estado');
            $table->index('fecha_hora_programada');
        });

        Schema::create('crm_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->string('nombre', 120);
            $table->string('tipo', 40)->default('captacion');
            $table->string('estado', 20)->default('draft');
            $table->json('filtros')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['sucursal_id', 'tipo']);
            $table->index('estado');
        });

        Schema::create('crm_campaign_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('campaign_id')->constrained('crm_campaigns')->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->cascadeOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('estado', 30)->default('pending');
            $table->dateTime('last_activity_at')->nullable();
            $table->timestamps();

            $table->index(['sucursal_id', 'campaign_id']);
            $table->index(['lead_id', 'cliente_id']);
            $table->index('estado');
        });

        Schema::create('taggables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->morphs('taggable');
            $table->timestamps();

            $table->unique(['tag_id', 'taggable_id', 'taggable_type']);
        });

        Schema::create('crm_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->restrictOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->nullOnDelete();
            $table->enum('canal', ['whatsapp', 'email', 'sms'])->default('whatsapp');
            $table->string('destino', 100);
            $table->text('contenido');
            $table->enum('estado', ['pendiente', 'enviado', 'fallido', 'entregado'])->default('pendiente');
            $table->timestamp('enviado_at')->nullable();
            $table->text('error_mensaje')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['sucursal_id', 'cliente_id']);
            $table->index('lead_id');
            $table->index('canal');
            $table->index('estado');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_messages');
        Schema::dropIfExists('taggables');
        Schema::dropIfExists('crm_campaign_targets');
        Schema::dropIfExists('crm_campaigns');
        Schema::dropIfExists('crm_tasks');
        Schema::dropIfExists('crm_activities');
        Schema::dropIfExists('crm_deals');

        Schema::table('clientes', function (Blueprint $table) {
            $table->dropForeign(['lead_origen_id']);
        });

        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('crm_stages');
        Schema::dropIfExists('loss_reasons');
    }
};
