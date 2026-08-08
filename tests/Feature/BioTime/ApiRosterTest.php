<?php

declare(strict_types=1);

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));
});

afterEach(function (): void {
    Carbon::setTestNow();
});

it('builds roster with active flag from vigente enrollment only', function () {
    $sedeA = biotimeSucursal('roster-a');
    $sedeB = biotimeSucursal('roster-b', false);
    biotimeAgentSetting($sedeA, 'roster-a');
    biotimeAgentSetting($sedeB, 'roster-b');

    $membresia = Membresia::factory()->create(['sucursal_id' => $sedeA->id]);

    $activo = Cliente::factory()->create(['sucursal_id' => $sedeA->id, 'codigo' => 'ACTIVO-01']);
    $vencido = Cliente::factory()->create(['sucursal_id' => $sedeA->id, 'codigo' => 'VENCIDO-01']);
    $otraSede = Cliente::factory()->create(['sucursal_id' => $sedeB->id, 'codigo' => 'OTRA-01']);
    Cliente::factory()->create(['sucursal_id' => $sedeA->id, 'codigo' => null]);

    biotimeEnrollment($activo, $membresia);
    biotimeEnrollment($vencido, $membresia, ['fecha_fin' => '2026-06-01']);

    $this->getJson('/api/biotime/roster', ['Authorization' => 'Bearer roster-a'])
        ->assertOk()
        ->assertJsonPath('sucursal_id', $sedeA->id)
        ->assertJsonFragment(['cliente_id' => $activo->id, 'emp_code' => 'ACTIVO-01', 'active' => true])
        ->assertJsonFragment(['cliente_id' => $vencido->id, 'emp_code' => 'VENCIDO-01', 'active' => false])
        ->assertJsonMissing(['cliente_id' => $otraSede->id]);
});
