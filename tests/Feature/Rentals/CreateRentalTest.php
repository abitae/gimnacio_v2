<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Rentals\Actions\CreateRentalAction;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\RentableSpaceRate;
use App\Domains\Rentals\Models\Rental;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user)->withSession(['sucursal_id' => $this->sucursal->id]);

    $this->space = RentableSpace::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Cancha 1',
        'estado' => 'activo',
        'precio' => 100,
    ]);

    RentableSpaceRate::create([
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => $this->space->id,
        'tipo_tarifa' => 'por_hora',
        'nombre' => 'Por hora',
        'precio' => 100,
    ]);

    $this->cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
});

test('crea reserva con precio calculado', function () {
    $fecha = now()->addDays(3)->toDateString();

    $rental = app(CreateRentalAction::class)->execute([
        'rentable_space_id' => $this->space->id,
        'cliente_id' => $this->cliente->id,
        'fecha' => $fecha,
        'hora_inicio' => '10:00',
        'hora_fin' => '12:00',
    ]);

    expect($rental->precio)->toBe('200.00')
        ->and($rental->estado)->toBe('reservado')
        ->and($rental->sucursal_id)->toBe($this->sucursal->id);
});

test('rechaza reservas solapadas', function () {
    $fecha = now()->addDays(3)->toDateString();

    Rental::create([
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => $this->space->id,
        'fecha' => $fecha,
        'hora_inicio' => '10:00',
        'hora_fin' => '11:00',
        'precio' => 100,
        'estado' => 'reservado',
    ]);

    expect(fn () => app(CreateRentalAction::class)->execute([
        'rentable_space_id' => $this->space->id,
        'fecha' => $fecha,
        'hora_inicio' => '10:30',
        'hora_fin' => '11:30',
    ]))->toThrow(InvalidArgumentException::class, 'El horario se solapa con otra reserva.');
});

test('endpoint store crea reserva via http', function () {
    $fecha = now()->addDays(5)->toDateString();

    $this->post(route('rentals.reservations.store'), [
        'rentable_space_id' => $this->space->id,
        'cliente_id' => $this->cliente->id,
        'fecha' => $fecha,
        'hora_inicio' => '14:00',
        'hora_fin' => '15:00',
    ])->assertRedirect();

    expect(Rental::query()->whereDate('fecha', $fecha)->count())->toBe(1);
});
