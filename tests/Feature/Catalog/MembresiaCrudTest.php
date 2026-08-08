<?php

use App\Domains\Catalog\Models\Membresia;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('lista membresías', function () {
    Membresia::factory()->count(2)->create(['sucursal_id' => $this->sucursal->id]);

    $this->actingAs($this->user)
        ->get(route('catalog.membresias.index'))
        ->assertOk();
});

test('crea membresía', function () {
    $response = $this->actingAs($this->user)
        ->from(route('catalog.membresias.index'))
        ->post(route('catalog.membresias.store'), [
            'nombre' => 'Plan Mensual',
            'duracion_dias' => 30,
            'precio' => 120,
        ]);

    $response->assertRedirect(route('catalog.membresias.index'));
    $this->assertDatabaseHas('membresias', ['nombre' => 'Plan Mensual']);
});

test('actualiza membresía', function () {
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $this->actingAs($this->user)
        ->from(route('catalog.membresias.index'))
        ->put(route('catalog.membresias.update', $membresia), ['precio' => 150])
        ->assertRedirect(route('catalog.membresias.index'));

    expect((float) $membresia->fresh()->precio)->toBe(150.0);
});

test('elimina membresía', function () {
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $this->actingAs($this->user)
        ->from(route('catalog.membresias.index'))
        ->delete(route('catalog.membresias.destroy', $membresia))
        ->assertRedirect(route('catalog.membresias.index'));

    $this->assertSoftDeleted('membresias', ['id' => $membresia->id]);
});
