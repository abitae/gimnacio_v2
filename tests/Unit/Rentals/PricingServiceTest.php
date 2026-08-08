<?php

use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\RentableSpaceRate;
use App\Domains\Rentals\Services\PricingService;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    session(['sucursal_id' => $this->sucursal->id]);

    $this->space = RentableSpace::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Pricing Test',
        'estado' => 'activo',
    ]);

    $this->service = app(PricingService::class);
    $this->fecha = now()->addMonth()->toDateString();
});

test('calcula precio por hora', function () {
    RentableSpaceRate::create([
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => $this->space->id,
        'tipo_tarifa' => 'por_hora',
        'precio' => 75,
    ]);

    $precio = $this->service->calculate($this->space->load('rates'), $this->fecha, '10:00', '12:00');

    expect($precio)->toBe('150.00');
});

test('aplica tarifa de día especial', function () {
    RentableSpaceRate::create([
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => $this->space->id,
        'tipo_tarifa' => 'por_hora',
        'precio' => 75,
    ]);

    RentableSpaceRate::create([
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => $this->space->id,
        'tipo_tarifa' => 'dia_especial',
        'precio' => 200,
        'fecha_especial' => $this->fecha,
    ]);

    $precio = $this->service->calculate($this->space->fresh()->load('rates'), $this->fecha, '10:00', '12:00');

    expect($precio)->toBe('200.00');
});

test('usa precio del espacio como fallback', function () {
    $this->space->update(['precio' => 30]);

    $precio = $this->service->calculate($this->space, $this->fecha, '09:00', '10:00');

    expect($precio)->toBe('30.00');
});
