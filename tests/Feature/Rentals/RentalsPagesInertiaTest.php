<?php

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('páginas alquileres responden con componentes Inertia', function () {
    $this->actingAs($this->user);

    $this->get(route('rentals.spaces.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Rentals/Spaces/Index')->has('spaces'));

    $this->get(route('rentals.calendar.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Rentals/Calendar/Index')->has('rentals'));

    $this->get(route('rentals.reservations.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Rentals/Reservations/Create')->has('spaces'));

    $this->get(route('rentals.operations.today'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Rentals/Operations/Today')->has('rentals'));

    $this->get(route('rentals.income.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Rentals/Income/Index')->has('summary'));
});

test('páginas alquileres retornan 403 para cafetin', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('rentals.spaces.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('rentals.calendar.index'))
        ->assertForbidden();
});
