<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table): void {
            $table->string('codigo', 50)->nullable()->after('numero_documento');
            $table->unsignedBigInteger('biotime_id')->nullable()->after('codigo');

            $table->unique(['sucursal_id', 'codigo'], 'clientes_sucursal_codigo_unique');
            $table->unique(['sucursal_id', 'biotime_id'], 'clientes_sucursal_biotime_unique');
        });

        Schema::create('bio_time_sucursal_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sucursal_id')->unique()->constrained('sucursales')->cascadeOnDelete();
            $table->text('webhook_secret')->nullable();
            $table->unsignedBigInteger('area_biotime_id')->nullable()->index();
            $table->unsignedBigInteger('denied_area_biotime_id')->nullable();
            $table->unsignedBigInteger('company_biotime_id')->nullable();
            $table->unsignedBigInteger('department_biotime_id')->nullable();
            $table->string('biotime_base_url')->nullable();
            $table->unsignedInteger('poll_interval_seconds')->default(3600);
            $table->boolean('enabled')->default(true)->index();
            $table->boolean('capacity_enforcement_enabled')->default(false);
            $table->unsignedInteger('employee_limit')->default(500);
            $table->unsignedInteger('employees_count')->nullable();
            $table->unsignedBigInteger('config_version')->default(1);
            $table->timestamp('last_received_at')->nullable()->index();
            $table->timestamp('last_heartbeat_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('bio_time_departments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->unsignedBigInteger('biotime_id');
            $table->string('dept_code', 50)->nullable()->index();
            $table->string('dept_name')->nullable();
            $table->unsignedBigInteger('parent_biotime_id')->nullable()->index();
            $table->json('raw_payload')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['sucursal_id', 'biotime_id'], 'bio_time_departments_sucursal_biotime_unique');
        });

        Schema::create('bio_time_areas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->unsignedBigInteger('biotime_id');
            $table->string('area_code', 50)->nullable()->index();
            $table->string('area_name')->nullable();
            $table->unsignedBigInteger('parent_biotime_id')->nullable()->index();
            $table->json('raw_payload')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['sucursal_id', 'biotime_id'], 'bio_time_areas_sucursal_biotime_unique');
        });

        Schema::create('bio_time_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->unsignedBigInteger('biotime_id')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('alias')->nullable();
            $table->string('ip_address')->nullable();
            $table->integer('state')->nullable()->index();
            $table->unsignedBigInteger('area_biotime_id')->nullable()->index();
            $table->timestamp('last_activity')->nullable()->index();
            $table->boolean('is_attendance')->default(false);
            $table->string('access_role', 20)->nullable();
            $table->boolean('access_enabled')->default(true);
            $table->unsignedInteger('capacity_limit')->default(500);
            $table->unsignedInteger('reported_users_count')->nullable();
            $table->unsignedInteger('protected_users_count')->default(0);
            $table->boolean('inventory_verified')->default(false);
            $table->string('inventory_source', 50)->nullable();
            $table->timestamp('inventory_synced_at')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['sucursal_id', 'biotime_id'], 'bio_time_devices_sucursal_biotime_unique');
            $table->unique(['sucursal_id', 'serial_number'], 'bio_time_devices_sucursal_serial_unique');
        });

        Schema::create('bio_time_device_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bio_time_device_id')->constrained('bio_time_devices')->cascadeOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->string('emp_code', 50);
            $table->boolean('managed')->default(false);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['bio_time_device_id', 'emp_code'], 'bio_time_device_users_device_code_unique');
        });

        Schema::create('bio_time_employees', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->unsignedBigInteger('biotime_id')->nullable();
            $table->string('emp_code', 50)->nullable()->index();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->unsignedBigInteger('department_biotime_id')->nullable()->index();
            $table->string('department_name')->nullable();
            $table->integer('app_status')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->date('hire_date')->nullable();
            $table->string('card_no')->nullable();
            $table->json('area_biotime_ids')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['sucursal_id', 'biotime_id'], 'bio_time_employees_sucursal_biotime_unique');
        });

        Schema::create('bio_time_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->unsignedBigInteger('biotime_id');
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->foreignId('asistencia_id')->nullable()->constrained('asistencias')->nullOnDelete();
            $table->string('emp_code', 50)->nullable()->index();
            $table->dateTime('punch_time')->nullable()->index();
            $table->string('punch_state', 20)->nullable();
            $table->string('punch_state_display')->nullable();
            $table->integer('verify_type')->nullable();
            $table->string('terminal_sn')->nullable()->index();
            $table->string('terminal_alias')->nullable();
            $table->dateTime('upload_time')->nullable();
            $table->string('department_name')->nullable();
            $table->string('position_name')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamp('synced_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['sucursal_id', 'biotime_id'], 'bio_time_transactions_sucursal_biotime_unique');
        });

        Schema::create('bio_time_sync_batches', function (Blueprint $table): void {
            $table->id();
            $table->uuid('batch_id')->unique();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->string('entity', 40)->index();
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedInteger('received')->default(0);
            $table->unsignedInteger('processed')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->timestamp('agent_timestamp')->nullable();
            $table->timestamp('received_at')->nullable()->index();
            $table->timestamp('processed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        Schema::create('bio_time_sync_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->uuid('batch_id')->index();
            $table->string('entity', 40)->index();
            $table->unsignedBigInteger('biotime_id')->nullable()->index();
            $table->string('status', 20)->index();
            $table->string('action', 40)->nullable();
            $table->json('payload')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('bio_time_mappings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->string('mapping_type', 30)->index();
            $table->unsignedBigInteger('biotime_id');
            $table->string('target_type', 30)->index();
            $table->unsignedBigInteger('target_id')->index();
            $table->timestamps();

            $table->unique(['sucursal_id', 'mapping_type', 'biotime_id'], 'bio_time_mappings_sucursal_type_biotime_unique');
        });

        Schema::create('bio_time_access_commands', function (Blueprint $table): void {
            $table->id();
            $table->uuid('idempotency_key')->nullable()->unique();
            $table->foreignId('sucursal_id')->constrained('sucursales')->cascadeOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('emp_code', 50)->index();
            $table->string('action', 20);
            $table->unsignedBigInteger('desired_area_biotime_id')->nullable()->index();
            $table->boolean('ensure_create')->default(false);
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('leased_at')->nullable();
            $table->timestamp('lease_expires_at')->nullable()->index();
            $table->text('last_error')->nullable();
            $table->timestamp('acked_at')->nullable();
            $table->timestamps();

            $table->index(['sucursal_id', 'status']);
            $table->index(['cliente_id', 'sucursal_id']);
        });

        Schema::create('integration_error_logs', function (Blueprint $table): void {
            $table->id();
            $table->enum('source', ['api', 'webhook']);
            $table->json('payload')->nullable();
            $table->text('error_message');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index('source');
            $table->index('resolved_at');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_error_logs');
        Schema::dropIfExists('bio_time_access_commands');
        Schema::dropIfExists('bio_time_mappings');
        Schema::dropIfExists('bio_time_sync_logs');
        Schema::dropIfExists('bio_time_sync_batches');
        Schema::dropIfExists('bio_time_transactions');
        Schema::dropIfExists('bio_time_employees');
        Schema::dropIfExists('bio_time_device_users');
        Schema::dropIfExists('bio_time_devices');
        Schema::dropIfExists('bio_time_areas');
        Schema::dropIfExists('bio_time_departments');
        Schema::dropIfExists('bio_time_sucursal_settings');

        Schema::table('clientes', function (Blueprint $table): void {
            $table->dropUnique('clientes_sucursal_codigo_unique');
            $table->dropUnique('clientes_sucursal_biotime_unique');
            $table->dropColumn(['codigo', 'biotime_id']);
        });
    }
};
