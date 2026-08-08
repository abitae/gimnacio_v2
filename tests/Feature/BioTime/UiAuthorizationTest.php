<?php

declare(strict_types=1);

use App\Domains\BioTime\Models\BioTimeDevice;
use Spatie\Permission\Models\Permission;
use Tests\Support\ActsWithSucursal;

it('allows branch admin with biotime.ver to view dashboard', function () {
    ActsWithSucursal::syncPermissions();
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext();

    session(['sucursal_id' => $sucursal->id]);
    biotimeAgentSetting($sucursal, 'ui-token');

    $this->actingAs($user)
        ->get('/biotime')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('BioTime/Dashboard/Index'));
});

it('forbids user without biotime.ver', function () {
    ActsWithSucursal::syncPermissions();
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('vendedor');

    session(['sucursal_id' => $sucursal->id]);

    $this->actingAs($user)->get('/biotime')->assertForbidden();
});

it('forbids mapping updates without biotime.editar', function () {
    ActsWithSucursal::syncPermissions();
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('vendedor');
    $user->givePermissionTo(Permission::findByName('biotime.ver', 'web'));

    session(['sucursal_id' => $sucursal->id]);

    $device = BioTimeDevice::query()->create([
        'sucursal_id' => $sucursal->id,
        'serial_number' => 'SN-UI',
        'access_role' => null,
    ]);

    $this->actingAs($user)
        ->put("/biotime/dispositivos/{$device->id}", [
            'access_role' => 'entrada',
            'access_enabled' => true,
            'inventory_verified' => false,
        ])
        ->assertForbidden();
});

it('allows history page for biotime.ver', function () {
    ActsWithSucursal::syncPermissions();
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('vendedor');
    $user->givePermissionTo(Permission::findByName('biotime.ver', 'web'));
    session(['sucursal_id' => $sucursal->id]);

    $this->actingAs($user)
        ->get('/biotime/historial')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('BioTime/History/Index'));
});
