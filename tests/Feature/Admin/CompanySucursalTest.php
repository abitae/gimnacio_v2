<?php

use App\Domains\Identity\Support\PermissionCatalog;
use App\Domains\Shared\Models\ComprobanteConfig;
use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ActsWithSucursal::syncPermissions();
});

test('super admin gestiona empresa y comprobantes', function () {
    $empresa = Empresa::factory()->create();
    $sucursal = Sucursal::factory()->create(['empresa_id' => $empresa->id]);
    $user = User::factory()->create([
        'empresa_id' => $empresa->id,
        'sucursal_id' => $sucursal->id,
    ]);
    $user->assignRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME);

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('admin.company.index'))
        ->assertOk();

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->from(route('admin.company.index'))
        ->put(route('admin.company.update', $empresa), [
            'razon_social' => 'Gym Demo SAC',
            'ruc' => '20123456789',
        ])
        ->assertRedirect(route('admin.company.index'));

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->from(route('admin.company.index'))
        ->post(route('admin.company.comprobantes.store'), [
            'tipo' => 'boleta',
            'serie' => 'B001',
            'activo' => true,
        ])
        ->assertRedirect(route('admin.company.index'));

    expect(ComprobanteConfig::query()->where('tipo', 'boleta')->exists())->toBeTrue();
});

test('branch admin no accede a empresa', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext();

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('admin.company.index'))
        ->assertForbidden();
});
