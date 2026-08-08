<?php

use App\Domains\Wellness\Models\Exercise;
use App\Domains\Wellness\Models\RoutineTemplate;
use App\Domains\Wellness\Models\RoutineTemplateDay;
use App\Domains\Wellness\Models\RoutineTemplateDayExercise;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('trainer');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('crea ejercicio y plantilla con días', function () {
    $exercise = Exercise::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Press banca',
        'tipo' => 'fuerza',
        'estado' => 'activo',
    ]);

    $template = RoutineTemplate::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Fuerza A',
        'frecuencia_dias_semana' => 3,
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
        'series' => 4,
        'repeticiones' => '8-10',
        'orden' => 0,
    ]);

    $template->load('days.exercises');

    expect($exercise->nombre)->toBe('Press banca')
        ->and($template->days)->toHaveCount(1)
        ->and($template->days->first()->exercises)->toHaveCount(1);
});

test('ejercicio global sin sucursal es visible en sucursal activa', function () {
    Exercise::create([
        'sucursal_id' => null,
        'nombre' => 'Flexiones',
        'tipo' => 'fuerza',
        'estado' => 'activo',
    ]);

    expect(Exercise::query()->count())->toBe(1);
});
