<?php

use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\Rental;
use App\Domains\Rentals\Services\AvailabilityService;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    session(['sucursal_id' => $this->sucursal->id]);

    $this->space = RentableSpace::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Test',
        'estado' => 'activo',
    ]);

    $this->service = app(AvailabilityService::class);
    $this->fecha = now()->addWeek()->toDateString();
});

test('detecta solape de horarios', function () {
    Rental::create([
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => $this->space->id,
        'fecha' => $this->fecha,
        'hora_inicio' => '09:00',
        'hora_fin' => '10:00',
        'precio' => 50,
        'estado' => 'confirmado',
    ]);

    expect($this->service->isAvailable($this->space->id, $this->fecha, '09:30', '10:30'))->toBeFalse();
});

test('ignora reservas canceladas', function () {
    Rental::create([
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => $this->space->id,
        'fecha' => $this->fecha,
        'hora_inicio' => '09:00',
        'hora_fin' => '10:00',
        'precio' => 50,
        'estado' => 'cancelado',
    ]);

    expect($this->service->isAvailable($this->space->id, $this->fecha, '09:30', '10:30'))->toBeTrue();
});

test('rechaza hora fin anterior a inicio', function () {
    expect(fn () => $this->service->assertAvailable([
        'rentable_space_id' => $this->space->id,
        'fecha' => $this->fecha,
        'hora_inicio' => '11:00',
        'hora_fin' => '10:00',
    ]))->toThrow(InvalidArgumentException::class);
});
