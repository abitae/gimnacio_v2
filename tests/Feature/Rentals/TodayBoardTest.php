<?php

use App\Domains\Rentals\Actions\CreateRentalAction;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\RentableSpaceRate;
use App\Domains\Rentals\Services\TodayBoardService;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user)->withSession(['sucursal_id' => $this->sucursal->id]);

    $space = RentableSpace::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Salón',
        'estado' => 'activo',
        'precio' => 40,
    ]);

    RentableSpaceRate::create([
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => $space->id,
        'tipo_tarifa' => 'por_hora',
        'precio' => 40,
    ]);

    $this->fecha = now()->addDay();
    $this->rental = app(CreateRentalAction::class)->execute([
        'rentable_space_id' => $space->id,
        'fecha' => $this->fecha->toDateString(),
        'hora_inicio' => '08:00',
        'hora_fin' => '09:00',
    ]);
});

test('bandeja del día lista reservas activas', function () {
    $items = app(TodayBoardService::class)->forDate($this->fecha, $this->sucursal->id);

    expect($items)->toHaveCount(1)
        ->and($items->first()->id)->toBe($this->rental->id);
});

test('endpoint operaciones hoy responde inertia', function () {
    $this->get(route('rentals.operations.today', ['fecha' => $this->fecha->toDateString()]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Rentals/Operations/Today')
            ->has('rentals', 1));
});
