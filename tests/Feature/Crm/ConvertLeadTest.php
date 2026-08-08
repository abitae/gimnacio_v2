<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Crm\Actions\ConvertLeadToClientAction;
use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Models\Lead;
use Database\Seeders\CrmStageSeeder;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('vendedor');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    (new CrmStageSeeder)->run();
    config(['crm.conversion.require_qualified_stage' => false]);
});

test('convierte lead a cliente y guarda lead_origen_id', function () {
    $stage = CrmStage::query()->where('nombre', 'Nuevo')->firstOrFail();

    $lead = Lead::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'tipo_documento' => 'dni',
        'numero_documento' => '70000099',
        'nombres' => 'Ana',
        'apellidos' => 'Ríos',
        'telefono' => '988776655',
        'estado' => 'nuevo',
        'stage_id' => $stage->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user);

    $result = app(ConvertLeadToClientAction::class)->execute($lead, [
        'tipo_documento' => 'dni',
        'numero_documento' => '70000099',
        'nombres' => 'Ana',
        'apellidos' => 'Ríos',
        'telefono' => '988776655',
    ]);

    expect($result['cliente']->lead_origen_id)->toBe($lead->id)
        ->and($result['lead']->converted_by)->toBe($this->user->id)
        ->and($result['lead']->converted_at)->not->toBeNull()
        ->and($result['cliente_created'])->toBeTrue();

    expect(Cliente::query()->where('numero_documento', '70000099')->exists())->toBeTrue();
});

test('vincula lead a cliente existente por documento', function () {
    $stage = CrmStage::query()->where('is_default', true)->firstOrFail();
    $cliente = Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'tipo_documento' => 'dni',
        'numero_documento' => '12345678',
    ]);

    $lead = Lead::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'stage_id' => $stage->id,
        'telefono' => '911111111',
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user);

    $result = app(ConvertLeadToClientAction::class)->execute($lead, [
        'tipo_documento' => 'dni',
        'numero_documento' => '12345678',
        'nombres' => $cliente->nombres,
        'apellidos' => $cliente->apellidos,
    ]);

    expect($result['cliente_created'])->toBeFalse()
        ->and($result['cliente']->id)->toBe($cliente->id);
});

test('endpoint convertir requiere crm.convertir', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');
    $stage = CrmStage::query()->where('is_default', true)->firstOrFail();
    $lead = Lead::factory()->create([
        'sucursal_id' => $sucursal->id,
        'stage_id' => $stage->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->post(route('crm.leads.convert', $lead), [
            'tipo_documento' => 'dni',
            'numero_documento' => '99999999',
            'nombres' => 'Test',
            'apellidos' => 'User',
        ])
        ->assertForbidden();
});
