<?php

use App\Domains\Rentals\Models\RentableSpace;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user)->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('lista espacios alquilables', function () {
    RentableSpace::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Cancha A',
        'tipo' => 'cancha_futbol',
        'estado' => 'activo',
    ]);

    $this->get(route('rentals.spaces.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Rentals/Spaces/Index')
            ->has('spaces.data', 1));
});

test('crea espacio alquilable con tarifa', function () {
    $this->post(route('rentals.spaces.store'), [
        'nombre' => 'Salón funcional',
        'tipo' => 'salon_funcional',
        'precio' => 50,
        'rates' => [
            ['tipo_tarifa' => 'por_hora', 'nombre' => 'Por hora', 'precio' => 80],
        ],
    ])->assertRedirect();

    $space = RentableSpace::query()->where('nombre', 'Salón funcional')->first();

    expect($space)->not->toBeNull()
        ->and($space->rates)->toHaveCount(1);
});

test('actualiza y elimina espacio', function () {
    $space = RentableSpace::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Voley',
        'estado' => 'activo',
    ]);

    $this->put(route('rentals.spaces.update', $space), [
        'nombre' => 'Voley actualizado',
        'estado' => 'inactivo',
    ])->assertRedirect();

    expect($space->fresh()->nombre)->toBe('Voley actualizado');

    $this->delete(route('rentals.spaces.destroy', $space))->assertRedirect();

    expect(RentableSpace::withTrashed()->find($space->id)->trashed())->toBeTrue();
});
