<?php

declare(strict_types=1);

it('requires auth on health and updates heartbeat', function () {
    $sucursal = biotimeSucursal('health-sede');
    $setting = biotimeAgentSetting($sucursal, 'health-token');

    $this->getJson('/api/biotime/health')->assertUnauthorized();

    $this->getJson('/api/biotime/health', ['Authorization' => 'Bearer health-token'])
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('sucursal_id', $sucursal->id);

    expect($setting->fresh()->last_heartbeat_at)->not->toBeNull();
});

it('lists bridge endpoints on health', function () {
    $sede = biotimeSucursal('health-ep');
    biotimeAgentSetting($sede, 'health-ep-token');

    $this->getJson('/api/biotime/health', ['Authorization' => 'Bearer health-ep-token'])
        ->assertOk()
        ->assertJsonFragment(['GET /api/biotime/commands'])
        ->assertJsonFragment(['POST /api/biotime/commands/{id}/ack'])
        ->assertJsonFragment(['GET /api/biotime/roster']);
});

it('rejects bridge endpoints when setting is disabled', function () {
    $sede = biotimeSucursal('bridge-off');
    biotimeAgentSetting($sede, 'off-token', enabled: false);

    $this->getJson('/api/biotime/commands', ['Authorization' => 'Bearer off-token'])->assertForbidden();
    $this->getJson('/api/biotime/roster', ['Authorization' => 'Bearer off-token'])->assertForbidden();
});
