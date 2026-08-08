<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\AssignRoutineFromTemplateAction;
use App\Domains\Wellness\Actions\RecordWorkoutSessionAction;
use App\Domains\Wellness\Models\Exercise;
use App\Domains\Wellness\Models\RoutineTemplate;
use App\Domains\Wellness\Models\RoutineTemplateDay;
use App\Domains\Wellness\Models\RoutineTemplateDayExercise;
use App\Domains\Wellness\Services\ComplianceCalculator;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('trainer');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('calcula cumplimiento según sesiones completadas y frecuencia', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $exercise = Exercise::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Remo',
        'tipo' => 'fuerza',
        'estado' => 'activo',
    ]);

    $template = RoutineTemplate::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => '3x semana',
        'frecuencia_dias_semana' => 3,
        'estado' => 'activa',
        'created_by' => $this->user->id,
    ]);

    $day = RoutineTemplateDay::create([
        'routine_template_id' => $template->id,
        'nombre' => 'Día A',
        'orden' => 0,
    ]);

    RoutineTemplateDayExercise::create([
        'routine_template_day_id' => $day->id,
        'exercise_id' => $exercise->id,
        'series' => 3,
        'orden' => 0,
    ]);

    $routine = app(AssignRoutineFromTemplateAction::class)->execute($template, [
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'trainer_user_id' => $this->user->id,
        'fecha_inicio' => now()->subWeek()->toDateString(),
        'estado' => 'activa',
    ]);

    app(RecordWorkoutSessionAction::class)->execute([
        'client_routine_id' => $routine->id,
        'fecha_hora' => now()->subDay(),
        'estado' => 'completada',
        'registrado_por' => $this->user->id,
    ], []);

    app(RecordWorkoutSessionAction::class)->execute([
        'client_routine_id' => $routine->id,
        'fecha_hora' => now(),
        'estado' => 'completada',
        'registrado_por' => $this->user->id,
    ], []);

    $pct = app(ComplianceCalculator::class)->calculate($routine);

    expect($pct)->toBeGreaterThan(0)
        ->and($pct)->toBeLessThanOrEqual(100);
});
