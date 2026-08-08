<?php

namespace Tests\Support;

use App\Domains\Identity\Actions\SyncPermissionsAction;
use App\Domains\Identity\Support\PermissionCatalog;
use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;

final class ActsWithSucursal
{
    public static function syncPermissions(): void
    {
        app(SyncPermissionsAction::class)->execute();
    }

    /**
     * @return array{user: User, sucursal: Sucursal, empresa: Empresa}
     */
    public static function branchAdminContext(?string $role = null): array
    {
        self::syncPermissions();

        $empresa = Empresa::factory()->create();
        $sucursal = Sucursal::factory()->create(['empresa_id' => $empresa->id]);
        $user = User::factory()->create([
            'empresa_id' => $empresa->id,
            'sucursal_id' => $sucursal->id,
        ]);
        $user->assignRole($role ?? PermissionCatalog::BRANCH_ADMIN_ROLE_NAME);

        return compact('user', 'sucursal', 'empresa');
    }
}
