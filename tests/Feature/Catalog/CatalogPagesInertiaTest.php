<?php

use App\Domains\Catalog\Models\Clase;
use App\Domains\Catalog\Models\Membresia;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('listado membresías responde con componente Inertia', function () {
    Membresia::factory()->count(2)->create(['sucursal_id' => $this->sucursal->id]);

    $response = $this->actingAs($this->user)->get(route('catalog.membresias.index'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Catalog/Membresias/Index')
        ->has('membresias.data', 2)
    );
});

test('listado clases responde con componente Inertia', function () {
    Clase::factory()->count(2)->create(['sucursal_id' => $this->sucursal->id]);

    $response = $this->actingAs($this->user)->get(route('catalog.clases.index'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Catalog/Clases/Index')
        ->has('clases.data', 2)
    );
});

test('formularios catálogo retornan 403 sin permiso', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('catalog.membresias.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('catalog.clases.index'))
        ->assertForbidden();
});
