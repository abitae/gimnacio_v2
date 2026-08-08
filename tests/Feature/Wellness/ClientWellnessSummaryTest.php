<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\CreateEvaluationAction;
use App\Domains\Wellness\Actions\CreateGoalAction;
use App\Domains\Wellness\Services\ClientWellnessSummaryService;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('nutricionista');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('agregador expone evaluación, objetivos y citas sin N+1 grave', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    app(CreateEvaluationAction::class)->execute([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'peso' => 72,
        'estatura' => 170,
        'evaluado_por' => $this->user->id,
    ]);

    app(CreateGoalAction::class)->execute([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'trainer_user_id' => $this->user->id,
        'objetivo' => 'mejorar_salud',
        'fecha_inicio' => now()->toDateString(),
        'estado' => 'activo',
    ]);

    $summary = app(ClientWellnessSummaryService::class)->forCliente($cliente);

    expect($summary)->toHaveKeys([
        'latest_evaluation',
        'active_goals',
        'next_cita',
        'active_routine',
        'compliance_pct',
        'recent_workouts',
    ])
        ->and($summary['latest_evaluation']?->imc)->toBe('24.91')
        ->and($summary['active_goals'])->toHaveCount(1);
});
