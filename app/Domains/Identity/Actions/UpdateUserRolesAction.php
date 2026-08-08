<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Hr\Services\StaffProfileService;
use App\Domains\Identity\Support\PermissionCatalog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\Permission\Models\Role;

final class UpdateUserRolesAction
{
    public function __construct(
        private readonly StaffProfileService $staffProfileService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data, User $actor): User
    {
        if ($user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME)
            && ! $actor->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME)) {
            throw new InvalidArgumentException('No puedes modificar un super administrador.');
        }

        return DB::transaction(function () use ($user, $data, $actor): User {
            if (array_key_exists('name', $data)) {
                $user->name = $data['name'];
            }

            if (array_key_exists('email', $data)) {
                $user->email = $data['email'];
            }

            if (array_key_exists('activo', $data)) {
                $user->activo = (bool) $data['activo'];
            }

            if (array_key_exists('sucursal_id', $data)) {
                $user->sucursal_id = $data['sucursal_id'];
            }

            $user->save();

            if (array_key_exists('roles', $data)) {
                $roles = $this->sanitizeRoles($data['roles'], $actor);
                $user->syncRoles($roles);
            }

            if (array_key_exists('sucursal_ids', $data)) {
                $user->sucursales()->sync($data['sucursal_ids']);
            }

            $roles = $user->roles->pluck('name')->all();
            $registrarPerfil = $data['registrar_perfil_empleado'] ?? true;

            if (! $user->activo) {
                $this->staffProfileService->deactivateForUser($user);
            } elseif ($this->staffProfileService->shouldSyncProfile($roles, (bool) $registrarPerfil)) {
                $this->staffProfileService->syncFromUser($user->fresh(['roles']), $this->hrDataFromInput($data));
            }

            return $user->fresh(['roles', 'sucursales', 'empleado']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function hrDataFromInput(array $data): array
    {
        return array_filter([
            'nombres' => $data['empleado_nombres'] ?? null,
            'apellidos' => $data['empleado_apellidos'] ?? null,
            'documento_tipo' => $data['documento_tipo'] ?? null,
            'documento_numero' => $data['documento_numero'] ?? null,
            'cargo' => $data['cargo'] ?? null,
            'telefono' => $data['telefono'] ?? null,
            'fecha_ingreso' => $data['fecha_ingreso'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @param  list<string>  $roles
     * @return list<string>
     */
    private function sanitizeRoles(array $roles, User $actor): array
    {
        $roles = array_values(array_unique(array_filter($roles)));

        if (! $actor->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME)) {
            $roles = array_values(array_filter(
                $roles,
                fn (string $role) => $role !== PermissionCatalog::SUPER_ADMIN_ROLE_NAME
            ));
        }

        foreach ($roles as $role) {
            if (! Role::query()->where('name', $role)->exists()) {
                throw new InvalidArgumentException("Rol inválido: {$role}");
            }
        }

        return $roles;
    }
}
