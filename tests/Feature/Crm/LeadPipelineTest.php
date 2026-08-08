<?php

use App\Domains\Crm\Actions\MoveLeadStageAction;
use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Models\Lead;
use App\Domains\Crm\Services\PipelineService;
use Database\Seeders\CrmStageSeeder;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('vendedor');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    (new CrmStageSeeder)->run();
});

test('mueve lead a etapa válida', function () {
    $negociacion = CrmStage::query()->where('nombre', 'Negociación')->firstOrFail();
    $contactado = CrmStage::query()->where('nombre', 'Contactado')->firstOrFail();

    $lead = Lead::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'stage_id' => $contactado->id,
        'estado' => 'contactado',
        'created_by' => $this->user->id,
    ]);

    $updated = app(MoveLeadStageAction::class)->execute($lead, $negociacion->id);

    expect($updated->stage_id)->toBe($negociacion->id)
        ->and($updated->estado)->toBe('negociacion');
});

test('rechaza transición inválida hacia atrás', function () {
    $nuevo = CrmStage::query()->where('nombre', 'Nuevo')->firstOrFail();
    $negociacion = CrmStage::query()->where('nombre', 'Negociación')->firstOrFail();

    $lead = Lead::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'stage_id' => $negociacion->id,
        'estado' => 'negociacion',
        'created_by' => $this->user->id,
    ]);

    expect(fn () => app(PipelineService::class)->moveToStage($lead, $nuevo->id))
        ->toThrow(InvalidArgumentException::class);
});

test('pipeline responde con permiso crm.ver', function () {
    $this->actingAs($this->user)
        ->get(route('crm.pipeline'))
        ->assertOk();
});

test('pipeline retorna 403 sin permiso', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('crm.pipeline'))
        ->assertForbidden();
});
