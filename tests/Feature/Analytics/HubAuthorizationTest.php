<?php

use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ActsWithSucursal::syncPermissions();
});

test('hub analitica requiere reporte.ver', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('trainer');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('analytics.hub'))
        ->assertForbidden();
});

test('hub analitica accesible con permiso caja', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('caja');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('analytics.hub'))
        ->assertOk();
});

test('reporte ventas requiere reporte.ventas', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('caja');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('analytics.reports.show', 'sales'))
        ->assertForbidden();
});

test('admin sucursal accede a reportes clave', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext();

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('analytics.reports.show', 'sales'))
        ->assertOk();
});
