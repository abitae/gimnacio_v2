<?php

declare(strict_types=1);

use App\Domains\BioTime\Services\EligibilityService;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::parse('2026-07-15'));
});

afterEach(function (): void {
    Carbon::setTestNow();
});

it('considers cliente eligible with active enrollment in date range', function () {
    $sucursal = biotimeSucursal('elig');
    $membresia = Membresia::factory()->create(['sucursal_id' => $sucursal->id]);
    $cliente = Cliente::factory()->create(['sucursal_id' => $sucursal->id, 'codigo_cliente' => fake()->unique()->numberBetween(1000, 9999)]);
    biotimeEnrollment($cliente, $membresia);

    $service = app(EligibilityService::class);

    expect($service->isEligible($cliente, $sucursal->id))->toBeTrue()
        ->and($service->listEligibleClienteIds($sucursal->id))->toContain($cliente->id);
});

it('excludes cliente with expired enrollment', function () {
    $sucursal = biotimeSucursal('no-elig');
    $membresia = Membresia::factory()->create(['sucursal_id' => $sucursal->id]);
    $cliente = Cliente::factory()->create(['sucursal_id' => $sucursal->id, 'codigo_cliente' => fake()->unique()->numberBetween(1000, 9999)]);
    biotimeEnrollment($cliente, $membresia, ['fecha_fin' => '2026-06-01']);

    expect(app(EligibilityService::class)->isEligible($cliente, $sucursal->id))->toBeFalse();
});
