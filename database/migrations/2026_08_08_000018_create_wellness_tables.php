<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->text('enfermedades')->nullable();
            $table->text('alergias')->nullable();
            $table->text('medicacion')->nullable();
            $table->text('restricciones_medicas')->nullable();
            $table->text('lesiones')->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('actualizado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['cliente_id', 'sucursal_id']);
            $table->index('sucursal_id');
        });

        Schema::create('evaluaciones_medidas_nutricion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->decimal('peso', 5, 2)->nullable();
            $table->decimal('estatura', 5, 2)->nullable();
            $table->decimal('imc', 5, 2)->nullable();
            $table->decimal('porcentaje_grasa', 5, 2)->nullable();
            $table->decimal('porcentaje_musculo', 5, 2)->nullable();
            $table->decimal('masa_muscular', 5, 2)->nullable();
            $table->decimal('masa_grasa', 5, 2)->nullable();
            $table->decimal('masa_osea', 5, 2)->nullable();
            $table->decimal('masa_residual', 5, 2)->nullable();
            $table->json('circunferencias')->nullable();
            $table->string('presion_arterial', 20)->nullable();
            $table->integer('frecuencia_cardiaca')->nullable();
            $table->string('objetivo')->nullable();
            $table->foreignId('nutricionista_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha_proxima_evaluacion')->nullable();
            $table->enum('estado', ['pendiente', 'completada', 'cancelada'])->default('completada');
            $table->text('observaciones')->nullable();
            $table->foreignId('evaluado_por')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['sucursal_id', 'cliente_id']);
            $table->index('evaluado_por');
            $table->index('nutricionista_id');
            $table->index('fecha_proxima_evaluacion');
            $table->index('estado');
            $table->index('created_at');
        });

        Schema::create('citas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->enum('tipo', ['evaluacion', 'consulta_nutricional', 'seguimiento', 'otro'])->default('evaluacion');
            $table->dateTime('fecha_hora');
            $table->integer('duracion_minutos')->default(60);
            $table->foreignId('nutricionista_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('trainer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('estado', ['programada', 'confirmada', 'en_curso', 'completada', 'cancelada', 'no_asistio'])->default('programada');
            $table->text('observaciones')->nullable();
            $table->foreignId('evaluacion_medidas_nutricion_id')->nullable()->constrained('evaluaciones_medidas_nutricion')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['sucursal_id', 'cliente_id']);
            $table->index('fecha_hora');
            $table->index('estado');
            $table->index('nutricionista_id');
            $table->index('trainer_user_id');
            $table->index('evaluacion_medidas_nutricion_id');
        });

        Schema::create('seguimientos_nutricion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('nutricionista_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cita_id')->nullable()->constrained('citas')->nullOnDelete();
            $table->enum('tipo', ['plan_inicial', 'seguimiento', 'recomendacion'])->default('seguimiento');
            $table->date('fecha');
            $table->string('objetivo')->nullable();
            $table->unsignedInteger('calorias_objetivo')->nullable();
            $table->json('macros')->nullable();
            $table->text('contenido')->nullable();
            $table->enum('estado', ['borrador', 'activo', 'archivado'])->default('activo');
            $table->timestamps();

            $table->index(['sucursal_id', 'cliente_id']);
            $table->index('nutricionista_id');
            $table->index('cita_id');
            $table->index('fecha');
            $table->index('tipo');
        });

        Schema::create('nutrition_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('trainer_user_id')->constrained('users')->restrictOnDelete();
            $table->string('objetivo', 60);
            $table->string('objetivo_personalizado', 200)->nullable();
            $table->date('fecha_inicio');
            $table->date('fecha_objetivo')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('estado', 20)->default('activo');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sucursal_id', 'cliente_id']);
            $table->index('trainer_user_id');
            $table->index('estado');
        });

        Schema::create('nutrition_goal_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('nutrition_goal_id')->constrained('nutrition_goals')->cascadeOnDelete();
            $table->date('fecha');
            $table->decimal('peso', 5, 2)->nullable();
            $table->json('medidas')->nullable();
            $table->text('observaciones')->nullable();
            $table->json('fotos')->nullable();
            $table->string('adherencia', 40)->nullable();
            $table->text('progreso_general')->nullable();
            $table->foreignId('registrado_por')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['sucursal_id', 'nutrition_goal_id']);
            $table->index('fecha');
        });

        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->nullable()->constrained('sucursales')->nullOnDelete();
            $table->string('nombre');
            $table->string('grupo_muscular_principal')->nullable();
            $table->json('musculos_secundarios')->nullable();
            $table->string('tipo');
            $table->string('nivel')->nullable();
            $table->string('equipamiento')->nullable();
            $table->text('descripcion_tecnica')->nullable();
            $table->text('errores_comunes')->nullable();
            $table->text('consejos_seguridad')->nullable();
            $table->string('video_url')->nullable();
            $table->string('estado')->default('activo');
            $table->timestamps();
            $table->softDeletes();

            $table->index('sucursal_id');
            $table->index('estado');
            $table->index('tipo');
            $table->index('grupo_muscular_principal');
        });

        Schema::create('routine_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->string('nombre');
            $table->string('objetivo')->nullable();
            $table->string('nivel')->nullable();
            $table->unsignedInteger('duracion_semanas')->nullable();
            $table->unsignedInteger('frecuencia_dias_semana')->nullable();
            $table->text('descripcion')->nullable();
            $table->json('tags')->nullable();
            $table->string('estado')->default('borrador');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('sucursal_id');
            $table->index('estado');
        });

        Schema::create('routine_template_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('routine_template_id')->constrained('routine_templates')->cascadeOnDelete();
            $table->string('nombre');
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index('routine_template_id');
        });

        Schema::create('routine_template_day_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('routine_template_day_id')->constrained('routine_template_days')->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained('exercises')->restrictOnDelete();
            $table->unsignedInteger('series')->default(3);
            $table->string('repeticiones')->nullable();
            $table->unsignedInteger('descanso_segundos')->nullable();
            $table->string('tempo')->nullable();
            $table->string('intensidad_rpe')->nullable();
            $table->string('metodo')->default('normal');
            $table->text('notas')->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index(['routine_template_day_id', 'orden'], 'rtde_day_orden');
        });

        Schema::create('client_routines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sucursal_id')->constrained('sucursales')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('routine_template_id')->nullable()->constrained('routine_templates')->nullOnDelete();
            $table->foreignId('trainer_user_id')->constrained('users')->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->text('objetivo_personal')->nullable();
            $table->text('restricciones')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('estado')->default('activa');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sucursal_id', 'cliente_id']);
            $table->index('estado');
            $table->index('fecha_inicio');
        });

        Schema::create('client_routine_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_routine_id')->constrained('client_routines')->cascadeOnDelete();
            $table->string('nombre');
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index('client_routine_id');
        });

        Schema::create('client_routine_day_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_routine_day_id')->constrained('client_routine_days')->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained('exercises')->restrictOnDelete();
            $table->unsignedInteger('series')->default(3);
            $table->string('repeticiones')->nullable();
            $table->unsignedInteger('descanso_segundos')->nullable();
            $table->string('tempo')->nullable();
            $table->string('intensidad_rpe')->nullable();
            $table->string('metodo')->default('normal');
            $table->text('notas')->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index('client_routine_day_id');
        });

        Schema::create('workout_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_routine_id')->constrained('client_routines')->cascadeOnDelete();
            $table->foreignId('client_routine_day_id')->nullable()->constrained('client_routine_days')->nullOnDelete();
            $table->dateTime('fecha_hora');
            $table->string('estado')->default('iniciada');
            $table->text('notas')->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('client_routine_id');
            $table->index('fecha_hora');
        });

        Schema::create('workout_session_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_session_id')->constrained('workout_sessions')->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained('exercises')->restrictOnDelete();
            $table->foreignId('client_routine_day_exercise_id')->nullable()->constrained('client_routine_day_exercises')->nullOnDelete();
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();

            $table->index('workout_session_id');
        });

        Schema::create('workout_session_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_session_exercise_id')->constrained('workout_session_exercises')->cascadeOnDelete();
            $table->unsignedInteger('set_numero');
            $table->decimal('peso', 8, 2)->nullable();
            $table->unsignedInteger('repeticiones')->nullable();
            $table->decimal('rpe', 4, 1)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->index('workout_session_exercise_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_session_sets');
        Schema::dropIfExists('workout_session_exercises');
        Schema::dropIfExists('workout_sessions');
        Schema::dropIfExists('client_routine_day_exercises');
        Schema::dropIfExists('client_routine_days');
        Schema::dropIfExists('client_routines');
        Schema::dropIfExists('routine_template_day_exercises');
        Schema::dropIfExists('routine_template_days');
        Schema::dropIfExists('routine_templates');
        Schema::dropIfExists('exercises');
        Schema::dropIfExists('nutrition_goal_progress');
        Schema::dropIfExists('nutrition_goals');
        Schema::dropIfExists('seguimientos_nutricion');
        Schema::dropIfExists('citas');
        Schema::dropIfExists('evaluaciones_medidas_nutricion');
        Schema::dropIfExists('health_records');
    }
};
