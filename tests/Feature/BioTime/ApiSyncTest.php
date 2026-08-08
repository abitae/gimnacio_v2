<?php

declare(strict_types=1);

use App\Domains\BioTime\Models\BioTimeDepartment;
use App\Domains\BioTime\Models\BioTimeSucursalSetting;
use App\Domains\BioTime\Models\BioTimeSyncBatch;
use Illuminate\Support\Facades\Queue;

it('rejects invalid BioTime tokens', function () {
    $sucursal = biotimeSucursal();
    biotimeAgentSetting($sucursal, 'valid-token');

    $this->postJson('/api/biotime/sync', [
        'entity' => 'departments',
        'timestamp' => '2026-05-28 16:00:00',
        'data' => [],
    ], ['Authorization' => 'Bearer invalid'])->assertUnauthorized();
});

it('rejects sync when sucursal setting is disabled', function () {
    $sucursal = biotimeSucursal('disabled-sede');
    biotimeAgentSetting($sucursal, 'disabled-token', enabled: false);

    $this->postJson('/api/biotime/sync', [
        'entity' => 'departments',
        'timestamp' => '2026-05-28 16:00:00',
        'data' => [],
    ], ['Authorization' => 'Bearer disabled-token'])
        ->assertForbidden()
        ->assertJsonPath('sucursal_id', $sucursal->id);
});

it('accepts X-BioTime-Secret header', function () {
    Queue::fake();
    $sucursal = biotimeSucursal('header-sede');
    biotimeAgentSetting($sucursal, 'header-token');

    $this->postJson('/api/biotime/sync', [
        'entity' => 'departments',
        'timestamp' => '2026-05-28 16:00:00',
        'data' => [
            ['id' => 1, 'dept_code' => 'ADM', 'dept_name' => 'Administracion'],
        ],
    ], ['X-BioTime-Secret' => 'header-token'])
        ->assertOk()
        ->assertJsonPath('sucursal_id', $sucursal->id);
});

it('validates the received entity', function () {
    $sucursal = biotimeSucursal('validate-sede');
    biotimeAgentSetting($sucursal, 'valid-token');

    $this->postJson('/api/biotime/sync', [
        'entity' => 'unknown',
        'timestamp' => '2026-05-28 16:00:00',
        'data' => [],
    ], ['Authorization' => 'Bearer valid-token'])->assertUnprocessable();
});

it('processes a department batch inline even when queue is enabled', function () {
    Queue::fake();
    config(['biotime.queue' => true]);

    $sucursal = biotimeSucursal('sync-sede');
    $setting = biotimeAgentSetting($sucursal, 'valid-token');

    $this->postJson('/api/biotime/sync', [
        'entity' => 'departments',
        'timestamp' => '2026-05-28 16:00:00',
        'data' => [
            ['id' => 1, 'dept_code' => 'ADM', 'dept_name' => 'Administracion'],
        ],
    ], ['Authorization' => 'Bearer valid-token'])
        ->assertOk()
        ->assertJsonPath('queued', false)
        ->assertJsonPath('processed', 1)
        ->assertJsonPath('sucursal_id', $sucursal->id);

    Queue::assertNothingPushed();
    expect(BioTimeSyncBatch::query()->where('entity', 'departments')->exists())->toBeTrue()
        ->and(BioTimeDepartment::query()->where('biotime_id', 1)->where('dept_code', 'ADM')->exists())->toBeTrue();

    $setting->refresh();
    expect($setting->last_received_at)->not->toBeNull()
        ->and($setting->last_heartbeat_at)->not->toBeNull();
});

it('isolates tokens per sucursal', function () {
    $sedeA = biotimeSucursal('sede-a', true);
    $sedeB = biotimeSucursal('sede-b', false);
    biotimeAgentSetting($sedeA, 'token-a');
    biotimeAgentSetting($sedeB, 'token-b');

    $this->postJson('/api/biotime/sync', [
        'entity' => 'departments',
        'timestamp' => '2026-05-28 16:00:00',
        'data' => [['id' => 10, 'dept_code' => 'A', 'dept_name' => 'Alpha']],
    ], ['Authorization' => 'Bearer token-a'])
        ->assertOk()
        ->assertJsonPath('sucursal_id', $sedeA->id);

    expect(BioTimeSucursalSetting::forSucursal($sedeA->id)->fresh()->last_received_at)->not->toBeNull()
        ->and(BioTimeSucursalSetting::forSucursal($sedeB->id)->fresh()->last_received_at)->toBeNull();
});
