<?php

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('hub de administracion responde inertia con secciones filtradas', function () {
    $this->actingAs($this->user)
        ->get(route('admin.hub'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Hub')
            ->has('sections', fn (Assert $sections) => $sections
                ->each(fn (Assert $section) => $section
                    ->has('title')
                    ->has('items')
                )
            )
        );
});

test('usuario sin permisos admin no accede al hub', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('admin.hub'))
        ->assertForbidden();
});
