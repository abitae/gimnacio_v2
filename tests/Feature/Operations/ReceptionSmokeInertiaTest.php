<?php

use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    session(['sucursal_id' => $this->sucursal->id]);
});

test('caja index expone props de caja abierta', function () {
    $this->get(route('operations.caja.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Operations/Caja/Index')
            ->has('caja_abierta')
            ->has('resumen')
            ->missing('historial'));
});

test('pos index responde con permiso', function () {
    $this->get(route('operations.pos.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Operations/Pos/Index')
            ->has('productos')
            ->has('servicios')
            ->has('payment_methods'));
});

test('checking index incluye ingresos en curso', function () {
    $this->get(route('operations.checking.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Operations/Checking/Index')
            ->has('ingresos_en_curso'));
});

test('smoke recepcion pages responden 200', function () {
    $this->get(route('operations.caja.index'))->assertOk();
    $this->get(route('operations.pos.index'))->assertOk();
    $this->get(route('operations.checking.index'))->assertOk();
    $this->get(route('operations.cxc.index'))->assertOk();
    $this->get(route('operations.coupons.index'))->assertOk();
});
