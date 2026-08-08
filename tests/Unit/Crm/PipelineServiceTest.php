<?php

use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Services\PipelineService;

test('permite avanzar etapas hacia adelante', function () {
    $contactado = new CrmStage(['nombre' => 'Contactado', 'orden' => 2, 'is_won' => false, 'is_lost' => false]);
    $contactado->id = 1;
    $interesado = new CrmStage(['nombre' => 'Interesado', 'orden' => 3, 'is_won' => false, 'is_lost' => false]);
    $interesado->id = 2;

    expect(app(PipelineService::class)->isValidTransition($contactado, $interesado))->toBeTrue();
});

test('rechaza saltos hacia atrás mayores a un paso', function () {
    $nuevo = new CrmStage(['nombre' => 'Nuevo', 'orden' => 1, 'is_won' => false, 'is_lost' => false]);
    $nuevo->id = 1;
    $negociacion = new CrmStage(['nombre' => 'Negociación', 'orden' => 6, 'is_won' => false, 'is_lost' => false]);
    $negociacion->id = 2;

    expect(app(PipelineService::class)->isValidTransition($negociacion, $nuevo))->toBeFalse();
});

test('mapea etapa ganada a estado ganado', function () {
    $won = new CrmStage(['nombre' => 'Cerrado-Ganado', 'orden' => 7, 'is_won' => true, 'is_lost' => false]);

    expect(app(PipelineService::class)->mapStageToEstado($won))->toBe('ganado');
});

test('mapea etapa perdida a estado perdido', function () {
    $lost = new CrmStage(['nombre' => 'Cerrado-Perdido', 'orden' => 8, 'is_won' => false, 'is_lost' => true]);

    expect(app(PipelineService::class)->mapStageToEstado($lost))->toBe('perdido');
});
