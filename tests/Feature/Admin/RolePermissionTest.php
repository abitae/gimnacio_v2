<?php

use App\Domains\Identity\Support\PermissionCatalog;
use Spatie\Permission\Models\Role;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('admin puede listar roles', function () {
    $this->actingAs($this->user)
        ->get(route('admin.roles.index'))
        ->assertOk();
});

test('admin puede actualizar permisos de rol caja', function () {
    $role = Role::findByName('caja');

    $this->actingAs($this->user)
        ->from(route('admin.roles.index'))
        ->put(route('admin.roles.update', $role), [
            'permissions' => ['caja.ver', 'caja.crear'],
        ])
        ->assertRedirect(route('admin.roles.index'));

    expect($role->fresh()->permissions->pluck('name')->all())
        ->toBe(['caja.ver', 'caja.crear']);
});

test('no se puede modificar rol super administrador', function () {
    $role = Role::findByName(PermissionCatalog::SUPER_ADMIN_ROLE_NAME);

    $this->actingAs($this->user)
        ->from(route('admin.roles.index'))
        ->put(route('admin.roles.update', $role), [
            'permissions' => ['cliente.ver'],
        ])
        ->assertRedirect(route('admin.roles.index'))
        ->assertSessionHasErrors('role');
});
