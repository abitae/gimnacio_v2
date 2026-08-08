<?php

use App\Domains\Identity\Support\PermissionCatalog;
use App\Models\User;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal, 'empresa' => $this->empresa] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('admin puede listar usuarios', function () {
    User::factory()->create(['empresa_id' => $this->empresa->id, 'sucursal_id' => $this->sucursal->id]);

    $this->actingAs($this->user)
        ->get(route('admin.users.index'))
        ->assertOk();
});

test('admin puede crear usuario', function () {
    $this->actingAs($this->user)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'name' => 'Nuevo Usuario',
            'email' => 'nuevo@example.com',
            'password' => 'password123',
            'roles' => ['caja'],
            'sucursal_ids' => [$this->sucursal->id],
        ])
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', ['email' => 'nuevo@example.com']);
});

test('no se puede asignar super admin sin ser super admin', function () {
    $this->actingAs($this->user)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'name' => 'Hacker',
            'email' => 'hack@example.com',
            'password' => 'password123',
            'roles' => [PermissionCatalog::SUPER_ADMIN_ROLE_NAME],
        ])
        ->assertRedirect(route('admin.users.index'));

    $created = User::query()->where('email', 'hack@example.com')->first();
    expect($created)->not->toBeNull()
        ->and($created->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME))->toBeFalse();
});
