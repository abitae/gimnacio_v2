<?php

declare(strict_types=1);

use App\Domains\BioTime\Models\BioTimeDevice;
use App\Domains\BioTime\Models\BioTimeTransaction;
use App\Domains\BioTime\Services\SyncService;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Operations\Models\Asistencia;
use Illuminate\Support\Str;

it('creates BioTime attendance when a transaction is linked to a client', function () {
    $sucursal = biotimeSucursal('tx-sede');
    $cliente = Cliente::factory()->create([
        'codigo' => 'C002',
        'sucursal_id' => $sucursal->id,
    ]);

    BioTimeDevice::query()->create([
        'sucursal_id' => $sucursal->id,
        'biotime_id' => 501,
        'serial_number' => 'SN-TX-IN',
        'alias' => 'Entrada',
        'access_role' => BioTimeDevice::ACCESS_ROLE_ENTRADA,
        'is_attendance' => true,
    ]);

    app(SyncService::class)->process('transactions', '2026-05-28 16:00:00', [[
        'id' => 100,
        'emp_code' => 'C002',
        'punch_time' => '2026-05-28 08:00:00',
        'punch_state' => '1',
        'terminal_sn' => 'SN-TX-IN',
    ]], (string) Str::uuid(), $sucursal->id);

    expect(BioTimeTransaction::query()->where('biotime_id', 100)->where('cliente_id', $cliente->id)->exists())->toBeTrue()
        ->and(Asistencia::query()->withoutGlobalScope('sucursal')->where('cliente_id', $cliente->id)->where('origen', 'biotime')->whereNull('fecha_hora_salida')->exists())->toBeTrue();
});

it('uses terminal access_role for entry/exit and ignores punch_state', function () {
    $sucursal = biotimeSucursal('role-sede');
    $cliente = Cliente::factory()->create(['codigo' => 'ROLE-01', 'sucursal_id' => $sucursal->id]);

    BioTimeDevice::query()->create([
        'sucursal_id' => $sucursal->id,
        'biotime_id' => 601,
        'serial_number' => 'SN-IN',
        'access_role' => 'entrada',
    ]);
    BioTimeDevice::query()->create([
        'sucursal_id' => $sucursal->id,
        'biotime_id' => 602,
        'serial_number' => 'SN-OUT',
        'access_role' => 'salida',
    ]);

    $svc = app(SyncService::class);
    $batch = (string) Str::uuid();

    $svc->process('transactions', '2026-07-16 10:00:00', [[
        'id' => 2001,
        'emp_code' => 'ROLE-01',
        'punch_time' => '2026-07-16 10:00:00',
        'punch_state' => '1',
        'terminal_sn' => 'SN-IN',
    ]], $batch, $sucursal->id);

    $open = Asistencia::query()->withoutGlobalScope('sucursal')->where('cliente_id', $cliente->id)->whereNull('fecha_hora_salida')->first();
    expect($open)->not->toBeNull();

    $svc->process('transactions', '2026-07-16 11:00:00', [[
        'id' => 2002,
        'emp_code' => 'ROLE-01',
        'punch_time' => '2026-07-16 11:00:00',
        'terminal_sn' => 'SN-OUT',
    ]], (string) Str::uuid(), $sucursal->id);

    expect($open->fresh()->fecha_hora_salida)->not->toBeNull();
});

it('skips asistencia when terminal has no access_role', function () {
    $sucursal = biotimeSucursal('norole-sede');
    $cliente = Cliente::factory()->create(['codigo' => 'NOROLE-01', 'sucursal_id' => $sucursal->id]);

    BioTimeDevice::query()->create([
        'sucursal_id' => $sucursal->id,
        'biotime_id' => 801,
        'serial_number' => 'SN-NONE',
        'access_role' => null,
    ]);

    app(SyncService::class)->process('transactions', '2026-07-16 10:00:00', [[
        'id' => 4001,
        'emp_code' => 'NOROLE-01',
        'punch_time' => '2026-07-16 10:00:00',
        'terminal_sn' => 'SN-NONE',
    ]], (string) Str::uuid(), $sucursal->id);

    expect(BioTimeTransaction::query()->where('biotime_id', 4001)->exists())->toBeTrue()
        ->and(Asistencia::query()->withoutGlobalScope('sucursal')->where('cliente_id', $cliente->id)->count())->toBe(0);
});
