<?php

use App\Domains\Identity\Actions\SyncPermissionsAction;
use App\Domains\Identity\Support\PermissionCatalog;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('sync permissions action sincroniza el catálogo completo', function () {
    $result = app(SyncPermissionsAction::class)->execute();

    expect($result['permissions'])->toBe(count(PermissionCatalog::permissionNames()))
        ->and($result['roles'])->toBe(count(PermissionCatalog::roleDefinitions()));

    expect(Permission::query()->count())->toBe(count(PermissionCatalog::permissionNames()));
    expect(Role::query()->pluck('name')->sort()->values()->all())
        ->toBe(collect(PermissionCatalog::roleNames())->sort()->values()->all());
});

test('rol cafetin tiene menos permisos que administrador de sucursal', function () {
    app(SyncPermissionsAction::class)->execute();

    $cafetin = Role::findByName('cafetin');
    $admin = Role::findByName(PermissionCatalog::BRANCH_ADMIN_ROLE_NAME);

    expect($cafetin->permissions)->toHaveCount(4)
        ->and($admin->permissions->count())->toBeGreaterThan($cafetin->permissions->count())
        ->and($cafetin->hasPermissionTo('punto_venta.ver'))->toBeTrue()
        ->and($cafetin->hasPermissionTo('usuario.ver'))->toBeFalse()
        ->and($admin->hasPermissionTo('usuario.ver'))->toBeTrue();
});
