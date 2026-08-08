<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\AssignRoutineFromTemplateAction;
use App\Domains\Wellness\Models\ClientRoutine;
use App\Domains\Wellness\Models\ClientRoutineDay;
use App\Domains\Wellness\Models\Exercise;
use App\Domains\Wellness\Models\RoutineTemplate;
use App\Domains\Wellness\Models\RoutineTemplateDay;
use App\Domains\Wellness\Models\RoutineTemplateDayExercise;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('trainer');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('asigna rutina copiando snapshot de días y ejercicios', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $exercise = Exercise::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Sentadilla',
        'tipo' => 'fuerza',
        'estado' => 'activo',
    ]);

    $template = RoutineTemplate::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Piernas',
        'frecuencia_dias_semana' => 2,
        'estado' => 'activa',
        'created_by' => $this->user->id,
    ]);

    $day = RoutineTemplateDay::create([
        'routine_template_id' => $template->id,
        'nombre' => 'Día pierna',
        'orden' => 0,
    ]);

    RoutineTemplateDayExercise::create([
        'routine_template_day_id' => $day->id,
        'exercise_id' => $exercise->id,
        'series' => 5,
        'repeticiones' => '5',
        'orden' => 0,
    ]);

    $routine = app(AssignRoutineFromTemplateAction::class)->execute($template, [
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'trainer_user_id' => $this->user->id,
        'fecha_inicio' => now()->toDateString(),
        'estado' => 'activa',
    ]);

    expect($routine)->toBeInstanceOf(ClientRoutine::class)
        ->and($routine->days)->toHaveCount(1)
        ->and($routine->days->first()->exercises)->toHaveCount(1)
        ->and(ClientRoutineDay::query()->count())->toBe(1);
});
