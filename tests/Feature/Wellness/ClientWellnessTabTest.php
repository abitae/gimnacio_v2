<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\CreateEvaluationAction;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('ficha cliente incluye wellness_summary para tab bienestar', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    app(CreateEvaluationAction::class)->execute([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'peso' => 80,
        'estatura' => 180,
        'evaluado_por' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('clients.show', $cliente))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Clients/Show')
            ->has('wellness_summary.latest_evaluation')
            ->where('wellness_summary.latest_evaluation.imc', '24.69')
        );
});
