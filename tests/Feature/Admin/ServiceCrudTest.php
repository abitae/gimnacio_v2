<?php

use App\Domains\Operations\Models\Servicio;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('crud servicios', function () {
    $this->actingAs($this->user)
        ->from(route('catalog.services.index'))
        ->post(route('catalog.services.store'), [
            'codigo' => 'SRV-01',
            'nombre' => 'Masaje',
            'precio' => 50,
            'estado' => 'activo',
        ])
        ->assertRedirect(route('catalog.services.index'));

    $servicio = Servicio::query()->where('codigo', 'SRV-01')->first();

    $this->actingAs($this->user)
        ->from(route('catalog.services.index'))
        ->put(route('catalog.services.update', $servicio), ['precio' => 60])
        ->assertRedirect(route('catalog.services.index'));

    expect((float) $servicio->fresh()->precio)->toBe(60.0);
});
