<?php

use App\Domains\Identity\Actions\SyncPermissionsAction;
use App\Domains\Identity\Support\PermissionCatalog;
use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    app(SyncPermissionsAction::class)->execute();
});

test('dashboard comparte sucursal, permissions y navigation', function () {
    $empresa = Empresa::factory()->create();
    $sucursal = Sucursal::factory()->create(['empresa_id' => $empresa->id]);

    $user = User::factory()->create([
        'empresa_id' => $empresa->id,
        'sucursal_id' => $sucursal->id,
    ]);
    $user->assignRole(PermissionCatalog::BRANCH_ADMIN_ROLE_NAME);

    $response = $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->has('sucursal', fn (Assert $prop) => $prop
            ->where('id', $sucursal->id)
            ->where('nombre', $sucursal->nombre)
            ->where('codigo', $sucursal->codigo)
            ->etc()
        )
        ->has('auth.permissions')
        ->where('auth.permissions', fn ($permissions) => count($permissions) > 0)
        ->has('navigation')
        ->where('navigation', fn ($navigation) => count($navigation) > 0)
    );
});
