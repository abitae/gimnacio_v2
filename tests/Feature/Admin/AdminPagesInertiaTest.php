<?php

use App\Domains\Operations\Models\CategoriaProducto;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Models\Servicio;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('paginas admin responden inertia', function () {
    $this->actingAs($this->user)->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Users/Index'));

    $this->actingAs($this->user)->get(route('admin.roles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Roles/Index'));

    $this->actingAs($this->user)->get(route('admin.employees.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Employees/Index'));

    $this->actingAs($this->user)->get(route('admin.payment-methods.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/PaymentMethods/Index'));
});

test('paginas catalogo responden inertia', function () {
    Producto::factory()->create(['sucursal_id' => $this->sucursal->id]);
    Servicio::factory()->create(['sucursal_id' => $this->sucursal->id]);
    CategoriaProducto::create(['sucursal_id' => $this->sucursal->id, 'nombre' => 'Bebidas', 'estado' => 'activo']);

    $this->actingAs($this->user)->get(route('catalog.products.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Catalog/Products/Index'));

    $this->actingAs($this->user)->get(route('catalog.services.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Catalog/Services/Index'));

    $this->actingAs($this->user)->get(route('catalog.categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Catalog/Categories/Index'));
});
