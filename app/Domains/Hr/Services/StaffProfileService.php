<?php

namespace App\Domains\Hr\Services;

use App\Domains\Hr\Models\Empleado;
use App\Models\User;
use Illuminate\Support\Collection;
use InvalidArgumentException;

final class StaffProfileService
{
    /** @var list<string> */
    public const OPERATIONAL_ROLES = [
        'vendedor',
        'trainer',
        'nutricionista',
        'caja',
        'cafetin',
        'administrador_sucursal',
    ];

    /**
     * @param  array<string, mixed>  $hrData
     */
    public function syncFromUser(User $user, array $hrData = []): Empleado
    {
        $sucursalId = (int) ($user->sucursal_id ?? session('sucursal_id'));

        if ($sucursalId === 0) {
            throw new InvalidArgumentException('El usuario debe tener una sucursal asignada para crear perfil HR.');
        }

        $this->assertUserBelongsToSucursal($user, $sucursalId);

        [$nombres, $apellidos] = $this->splitName($user->name);

        $attributes = [
            'sucursal_id' => $sucursalId,
            'user_id' => $user->id,
            'nombres' => $hrData['nombres'] ?? $nombres,
            'apellidos' => $hrData['apellidos'] ?? $apellidos,
            'documento_tipo' => $hrData['documento_tipo'] ?? 'dni',
            'documento_numero' => $hrData['documento_numero'] ?? 'USR-'.$user->id,
            'cargo' => $hrData['cargo'] ?? $this->cargoFromRoles($user),
            'telefono' => $hrData['telefono'] ?? null,
            'fecha_ingreso' => $hrData['fecha_ingreso'] ?? null,
            'estado' => $user->activo ? 'activo' : 'inactivo',
        ];

        $empleado = Empleado::query()->where('user_id', $user->id)->first();

        if ($empleado !== null) {
            $empleado->update($attributes);

            return $empleado->fresh(['user']);
        }

        return Empleado::create($attributes);
    }

    public function linkExisting(User $user, Empleado $empleado): Empleado
    {
        if ($empleado->user_id !== null && $empleado->user_id !== $user->id) {
            throw new InvalidArgumentException('El empleado ya está vinculado a otro usuario.');
        }

        $sucursalId = (int) ($user->sucursal_id ?? $empleado->sucursal_id);
        $this->assertUserBelongsToSucursal($user, $sucursalId);

        if ((int) $empleado->sucursal_id !== $sucursalId) {
            throw new InvalidArgumentException('La sucursal del empleado debe coincidir con la del usuario.');
        }

        $empleado->update(['user_id' => $user->id]);

        return $empleado->fresh(['user']);
    }

    public function unlink(User $user): void
    {
        Empleado::query()
            ->where('user_id', $user->id)
            ->update(['user_id' => null]);
    }

    public function deactivateForUser(User $user): void
    {
        Empleado::query()
            ->where('user_id', $user->id)
            ->update(['estado' => 'inactivo']);
    }

    /**
     * @param  list<string>  $roles
     */
    public function shouldSyncProfile(array $roles, bool $explicitFlag = true): bool
    {
        if (! $explicitFlag) {
            return false;
        }

        return $this->hasOperationalRole($roles);
    }

    /**
     * @param  list<string>  $roles
     */
    public function hasOperationalRole(array $roles): bool
    {
        return array_intersect($roles, self::OPERATIONAL_ROLES) !== [];
    }

    /**
     * @return Collection<int, User>
     */
    public function listStaffByRole(int $sucursalId, string $role): Collection
    {
        return User::query()
            ->where('activo', true)
            ->where(function ($query) use ($sucursalId): void {
                $query->where('sucursal_id', $sucursalId)
                    ->orWhereHas('sucursales', fn ($q) => $q->where('sucursales.id', $sucursalId));
            })
            ->role($role)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'sucursal_id']);
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function splitName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name), 2) ?: [];

        return [
            $parts[0] ?? $name,
            $parts[1] ?? '',
        ];
    }

    private function assertUserBelongsToSucursal(User $user, int $sucursalId): void
    {
        if ((int) $user->sucursal_id === $sucursalId) {
            return;
        }

        if ($user->sucursales()->where('sucursales.id', $sucursalId)->exists()) {
            return;
        }

        throw new InvalidArgumentException('El usuario no pertenece a la sucursal indicada.');
    }

    private function cargoFromRoles(User $user): ?string
    {
        $roleLabels = [
            'vendedor' => 'Vendedor',
            'trainer' => 'Trainer',
            'nutricionista' => 'Nutricionista',
            'caja' => 'Caja',
            'cafetin' => 'Cafetín',
            'administrador_sucursal' => 'Administrador de sucursal',
        ];

        foreach (self::OPERATIONAL_ROLES as $role) {
            if ($user->hasRole($role)) {
                return $roleLabels[$role] ?? $role;
            }
        }

        return null;
    }
}
