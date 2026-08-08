<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\CreateGoalAction;
use App\Domains\Wellness\Actions\RecordGoalProgressAction;
use App\Domains\Wellness\Models\NutritionGoal;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('nutricionista');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('crea objetivo nutricional activo', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $goal = app(CreateGoalAction::class)->execute([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'trainer_user_id' => $this->user->id,
        'objetivo' => 'bajar_grasa',
        'fecha_inicio' => now()->toDateString(),
        'estado' => 'activo',
    ]);

    expect($goal)->toBeInstanceOf(NutritionGoal::class)
        ->and($goal->estado)->toBe('activo');
});

test('registra progreso de objetivo', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $goal = app(CreateGoalAction::class)->execute([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'trainer_user_id' => $this->user->id,
        'objetivo' => 'mantener_peso',
        'fecha_inicio' => now()->toDateString(),
        'estado' => 'activo',
    ]);

    $progress = app(RecordGoalProgressAction::class)->execute([
        'sucursal_id' => $this->sucursal->id,
        'nutrition_goal_id' => $goal->id,
        'fecha' => now()->toDateString(),
        'peso' => 68.5,
        'registrado_por' => $this->user->id,
    ]);

    expect($progress->peso)->toBe('68.50')
        ->and($goal->progress()->count())->toBe(1);
});
