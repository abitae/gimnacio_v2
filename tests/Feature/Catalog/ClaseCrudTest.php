<?php

use App\Domains\Catalog\Models\Clase;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('lista clases', function () {
    Clase::factory()->count(2)->create(['sucursal_id' => $this->sucursal->id]);

    $this->actingAs($this->user)
        ->get(route('catalog.clases.index'))
        ->assertOk();
});

test('crea clase', function () {
    $response = $this->actingAs($this->user)
        ->from(route('catalog.clases.index'))
        ->post(route('catalog.clases.store'), [
            'nombre' => 'Yoga',
            'sesiones' => 8,
            'precio' => 80,
        ]);

    $response->assertRedirect(route('catalog.clases.index'));
    $this->assertDatabaseHas('clases', ['nombre' => 'Yoga']);
});

test('actualiza clase', function () {
    $clase = Clase::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $this->actingAs($this->user)
        ->from(route('catalog.clases.index'))
        ->put(route('catalog.clases.update', $clase), ['precio' => 95])
        ->assertRedirect(route('catalog.clases.index'));

    expect((float) $clase->fresh()->precio)->toBe(95.0);
});

test('elimina clase', function () {
    $clase = Clase::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $this->actingAs($this->user)
        ->from(route('catalog.clases.index'))
        ->delete(route('catalog.clases.destroy', $clase))
        ->assertRedirect(route('catalog.clases.index'));

    $this->assertSoftDeleted('clases', ['id' => $clase->id]);
});
