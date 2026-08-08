<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\AssignRoutineFromTemplateAction;
use App\Domains\Wellness\Actions\RecordWorkoutSessionAction;
use App\Domains\Wellness\Models\Exercise;
use App\Domains\Wellness\Models\RoutineTemplate;
use App\Domains\Wellness\Models\RoutineTemplateDay;
use App\Domains\Wellness\Models\RoutineTemplateDayExercise;
use App\Domains\Wellness\Models\WorkoutSession;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('trainer');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('registra sesión de entrenamiento con series', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $exercise = Exercise::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Peso muerto',
        'tipo' => 'fuerza',
        'estado' => 'activo',
    ]);

    $template = RoutineTemplate::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Full body',
        'estado' => 'activa',
        'created_by' => $this->user->id,
    ]);

    $day = RoutineTemplateDay::create([
        'routine_template_id' => $template->id,
        'nombre' => 'Día 1',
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
        'fecha_inicio' => now()->toDateString(),
        'estado' => 'activa',
    ]);

    $session = app(RecordWorkoutSessionAction::class)->execute([
        'client_routine_id' => $routine->id,
        'fecha_hora' => now(),
        'estado' => 'completada',
        'registrado_por' => $this->user->id,
    ], [
        [
            'exercise_id' => $exercise->id,
            'sets' => [
                ['set_numero' => 1, 'peso' => 80, 'repeticiones' => 5],
            ],
        ],
    ]);

    expect($session)->toBeInstanceOf(WorkoutSession::class)
        ->and($session->exercises)->toHaveCount(1)
        ->and($session->exercises->first()->sets)->toHaveCount(1);
});
