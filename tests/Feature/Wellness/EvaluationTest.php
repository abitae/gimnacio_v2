<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\CreateEvaluationAction;
use App\Domains\Wellness\Models\EvaluacionMedidasNutricion;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('nutricionista');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('calcula IMC al crear evaluación con peso y estatura', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $evaluation = app(CreateEvaluationAction::class)->execute([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'peso' => 70,
        'estatura' => 175,
        'evaluado_por' => $this->user->id,
    ]);

    expect($evaluation->imc)->toBe('22.86')
        ->and(EvaluacionMedidasNutricion::query()->count())->toBe(1);
});

test('no calcula IMC sin estatura', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $evaluation = app(CreateEvaluationAction::class)->execute([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'peso' => 70,
        'evaluado_por' => $this->user->id,
    ]);

    expect($evaluation->imc)->toBeNull();
});
