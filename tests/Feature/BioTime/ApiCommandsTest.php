<?php

declare(strict_types=1);

use App\Domains\BioTime\Models\BioTimeAccessCommand;
use App\Domains\BioTime\Models\BioTimeEmployee;
use App\Domains\BioTime\Services\AccessCommandService;
use App\Domains\Clients\Models\Cliente;

it('lists pending commands for the authenticated sucursal and marks them processing', function () {
    $sedeA = biotimeSucursal('cmd-a');
    $sedeB = biotimeSucursal('cmd-b', false);
    biotimeAgentSetting($sedeA, 'token-a');
    biotimeAgentSetting($sedeB, 'token-b');

    $clienteA = Cliente::factory()->create(['sucursal_id' => $sedeA->id, 'codigo_cliente' => 201]);
    $clienteB = Cliente::factory()->create(['sucursal_id' => $sedeB->id, 'codigo_cliente' => 202]);

    $service = app(AccessCommandService::class);
    $cmdA = $service->enqueue($sedeA, $clienteA, BioTimeAccessCommand::ACTION_ACTIVATE);
    $service->enqueue($sedeB, $clienteB, BioTimeAccessCommand::ACTION_DEACTIVATE);

    $this->getJson('/api/biotime/commands?limit=50', ['Authorization' => 'Bearer token-a'])
        ->assertOk()
        ->assertJsonPath('sucursal_id', $sedeA->id)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $cmdA->id)
        ->assertJsonPath('data.0.status', 'processing');

    expect($cmdA->fresh()->status)->toBe(BioTimeAccessCommand::STATUS_PROCESSING);
});

it('acks a command only for its own sucursal', function () {
    $sedeA = biotimeSucursal('ack-a');
    $sedeB = biotimeSucursal('ack-b', false);
    biotimeAgentSetting($sedeA, 'ack-token-a');
    biotimeAgentSetting($sedeB, 'ack-token-b');

    $cliente = Cliente::factory()->create(['sucursal_id' => $sedeA->id, 'codigo_cliente' => 301]);
    $command = app(AccessCommandService::class)->enqueue($sedeA, $cliente, BioTimeAccessCommand::ACTION_ACTIVATE);

    $this->postJson("/api/biotime/commands/{$command->id}/ack", [
        'status' => 'acked',
    ], ['Authorization' => 'Bearer ack-token-b'])->assertNotFound();

    $this->postJson("/api/biotime/commands/{$command->id}/ack", [
        'status' => 'acked',
        'biotime_id' => 4401,
    ], ['Authorization' => 'Bearer ack-token-a'])
        ->assertOk()
        ->assertJsonPath('command.status', 'acked');

    expect($cliente->fresh()->biotime_id)->toBe(4401)
        ->and(BioTimeEmployee::query()->where('biotime_id', 4401)->where('cliente_id', $cliente->id)->exists())->toBeTrue();
});

it('increments attempts on failed ack', function () {
    $sede = biotimeSucursal('fail-ack');
    biotimeAgentSetting($sede, 'fail-token');
    $cliente = Cliente::factory()->create(['sucursal_id' => $sede->id, 'codigo_cliente' => fake()->unique()->numberBetween(1000, 9999)]);
    $command = app(AccessCommandService::class)->enqueue($sede, $cliente, BioTimeAccessCommand::ACTION_DEACTIVATE);

    $this->postJson("/api/biotime/commands/{$command->id}/ack", [
        'status' => 'failed',
        'error' => 'device offline',
    ], ['Authorization' => 'Bearer fail-token'])
        ->assertOk()
        ->assertJsonPath('command.status', 'failed');

    expect($command->fresh()->last_error)->toBe('device offline');
});
