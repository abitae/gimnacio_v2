<?php

declare(strict_types=1);

use App\Domains\BioTime\Models\BioTimeDevice;
use App\Domains\BioTime\Models\BioTimeTransaction;
use App\Domains\BioTime\Services\SyncService;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Operations\Models\Asistencia;
use Illuminate\Support\Str;

it('does not duplicate asistencia when the same transaction is synced twice', function () {
    $sucursal = biotimeSucursal('idem');
    $cliente = Cliente::factory()->create(['sucursal_id' => $sucursal->id, 'codigo_cliente' => fake()->unique()->numberBetween(1000, 9999)]);

    BioTimeDevice::query()->create([
        'sucursal_id' => $sucursal->id,
        'serial_number' => 'SN-IDEM',
        'access_role' => 'entrada',
    ]);

    $payload = [[
        'id' => 9001,
        'emp_code' => 'IDEM-01',
        'punch_time' => '2026-07-16 09:00:00',
        'terminal_sn' => 'SN-IDEM',
    ]];

    $svc = app(SyncService::class);
    $svc->process('transactions', '2026-07-16 09:00:00', $payload, (string) Str::uuid(), $sucursal->id);
    $svc->process('transactions', '2026-07-16 09:00:00', $payload, (string) Str::uuid(), $sucursal->id);

    expect(BioTimeTransaction::query()->where('biotime_id', 9001)->count())->toBe(1)
        ->and(Asistencia::query()->withoutGlobalScope('sucursal')->where('cliente_id', $cliente->id)->where('origen', 'biotime')->count())->toBe(1);
});
