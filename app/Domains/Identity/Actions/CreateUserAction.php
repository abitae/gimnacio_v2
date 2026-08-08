<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Hr\Services\StaffProfileService;
use App\Domains\Identity\Support\PermissionCatalog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Spatie\Permission\Models\Role;

final class CreateUserAction
{
    public function __construct(
        private readonly StaffProfileService $staffProfileService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $roles = $this->sanitizeRoles($data['roles'] ?? [], $actor);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'empresa_id' => $data['empresa_id'] ?? $actor->empresa_id,
                'sucursal_id' => $data['sucursal_id'] ?? session('sucursal_id'),
                'activo' => $data['activo'] ?? true,
            ]);

            if ($roles !== []) {
                $user->syncRoles($roles);
            }

            $sucursalIds = $data['sucursal_ids'] ?? [];

            if ($sucursalIds !== []) {
                $user->sucursales()->sync($sucursalIds);
            }

            $registrarPerfil = $data['registrar_perfil_empleado'] ?? true;

            if ($this->staffProfileService->shouldSyncProfile($roles, (bool) $registrarPerfil)) {
                $this->staffProfileService->syncFromUser($user->fresh(['roles']), $this->hrDataFromInput($data));
            }

            return $user->fresh(['roles', 'empleado']);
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
