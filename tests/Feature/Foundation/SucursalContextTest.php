<?php

use App\Domains\Identity\Actions\SyncPermissionsAction;
use App\Domains\Identity\Support\PermissionCatalog;
use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;

beforeEach(function () {
    app(SyncPermissionsAction::class)->execute();
});

test('redirige a seleccionar sucursal cuando no hay contexto en sesión', function () {
    $empresa = Empresa::factory()->create();
    $sucursalA = Sucursal::factory()->create(['empresa_id' => $empresa->id, 'codigo' => 'A1']);
    Sucursal::factory()->create(['empresa_id' => $empresa->id, 'codigo' => 'A2']);

    $user = User::factory()->create([
        'empresa_id' => $empresa->id,
        'sucursal_id' => $sucursalA->id,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route('sucursal.select'));
});

test('puede fijar sucursal en sesión', function () {
    $empresa = Empresa::factory()->create();
    $sucursal = Sucursal::factory()->create(['empresa_id' => $empresa->id]);

    $user = User::factory()->create([
        'empresa_id' => $empresa->id,
        'sucursal_id' => $sucursal->id,
    ]);

    $response = $this->actingAs($user)->post(route('sucursal.set'), [
        'sucursal_id' => $sucursal->id,
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertEquals($sucursal->id, session('sucursal_id'));
});

test('retorna 403 al intentar fijar sucursal ajena', function () {
    $empresaA = Empresa::factory()->create();
    $empresaB = Empresa::factory()->create();
    $sucursalA = Sucursal::factory()->create(['empresa_id' => $empresaA->id]);
    $sucursalB = Sucursal::factory()->create(['empresa_id' => $empresaB->id]);

    $user = User::factory()->create([
        'empresa_id' => $empresaA->id,
        'sucursal_id' => $sucursalA->id,
    ]);
    $user->assignRole(PermissionCatalog::BRANCH_ADMIN_ROLE_NAME);

    $response = $this->actingAs($user)->post(route('sucursal.set'), [
        'sucursal_id' => $sucursalB->id,
    ]);

    $response->assertForbidden();
    expect(session('sucursal_id'))->toBeNull();
});

test('usuario con pivot sucursal_user puede elegir sucursales asignadas', function () {
    $empresa = Empresa::factory()->create();
    $sucursalA = Sucursal::factory()->create(['empresa_id' => $empresa->id, 'codigo' => 'PVT-A']);
    $sucursalB = Sucursal::factory()->create(['empresa_id' => $empresa->id, 'codigo' => 'PVT-B']);
    Sucursal::factory()->create(['empresa_id' => $empresa->id, 'codigo' => 'PVT-C']);

    $user = User::factory()->create([
        'empresa_id' => $empresa->id,
        'sucursal_id' => $sucursalA->id,
    ]);
    $user->sucursales()->sync([$sucursalA->id, $sucursalB->id]);

    $available = \App\Domains\Shared\Middleware\EnsureSucursalContext::availableSucursales($user);

    expect($available->pluck('id')->all())->toEqualCanonicalizing([
        $sucursalA->id,
        $sucursalB->id,
    ]);

    $response = $this->actingAs($user)->post(route('sucursal.set'), [
        'sucursal_id' => $sucursalB->id,
    ]);

    $response->assertRedirect(route('dashboard'));
    expect(session('sucursal_id'))->toBe($sucursalB->id);
});
