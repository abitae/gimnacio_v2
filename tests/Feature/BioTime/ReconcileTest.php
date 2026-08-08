<?php

declare(strict_types=1);

use App\Domains\BioTime\Models\BioTimeAccessCommand;
use App\Domains\BioTime\Models\BioTimeEmployee;
use App\Domains\BioTime\Models\BioTimeSucursalSetting;
use App\Domains\BioTime\Services\AccessCommandService;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));
});

afterEach(function (): void {
    Carbon::setTestNow();
});

it('reconciles eligible cliente into pending activate', function () {
    $sucursal = biotimeSucursal('act');
    BioTimeSucursalSetting::forSucursal($sucursal->id)->forceFill([
        'enabled' => true,
        'area_biotime_id' => 2,
    ])->save();

    $membresia = Membresia::factory()->create(['sucursal_id' => $sucursal->id]);
    $cliente = Cliente::factory()->create(['sucursal_id' => $sucursal->id, 'codigo_cliente' => fake()->unique()->numberBetween(1000, 9999)]);
    biotimeEnrollment($cliente, $membresia);

    $result = app(AccessCommandService::class)->reconcileSucursal($sucursal->id);

    expect($result['activated'])->toBe(1)
        ->and($result['skipped'])->toBeFalse()
        ->and(BioTimeAccessCommand::query()
            ->where('cliente_id', $cliente->id)
            ->where('action', 'activate')
            ->where('status', 'pending')
            ->exists())->toBeTrue();
});

it('enqueues deactivate when cliente becomes ineligible after being active', function () {
    $sucursal = biotimeSucursal('venc');
    BioTimeSucursalSetting::forSucursal($sucursal->id)->forceFill(['enabled' => true, 'area_biotime_id' => 2])->save();

    $membresia = Membresia::factory()->create(['sucursal_id' => $sucursal->id]);
    $cliente = Cliente::factory()->create(['sucursal_id' => $sucursal->id, 'codigo_cliente' => fake()->unique()->numberBetween(1000, 9999)]);
    $enrollment = biotimeEnrollment($cliente, $membresia);

    app(AccessCommandService::class)->reconcileSucursal($sucursal->id);
    BioTimeAccessCommand::query()
        ->where('cliente_id', $cliente->id)
        ->update(['status' => BioTimeAccessCommand::STATUS_ACKED]);

    BioTimeEmployee::query()->create([
        'sucursal_id' => $sucursal->id,
        'cliente_id' => $cliente->id,
        'emp_code' => (string) $cliente->codigo_cliente,
        'biotime_id' => 99,
    ]);

    $enrollment->withoutEvents(function () use ($enrollment): void {
        $enrollment->forceFill(['fecha_fin' => '2026-06-01', 'estado' => 'vencido'])->save();
    });

    $result = app(AccessCommandService::class)->reconcileSucursal($sucursal->id);

    expect($result['deactivated'])->toBe(1);
});
