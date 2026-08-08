<?php

namespace App\Domains\Clients\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class StaffBelongsToSucursal implements ValidationRule
{
    public function __construct(
        private readonly ?int $sucursalId,
        private readonly string $role,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if ($this->sucursalId === null) {
            $fail('No hay sucursal activa en sesión.');

            return;
        }

        $user = User::query()->find((int) $value);

        if ($user === null || ! $user->activo) {
            $fail('El personal seleccionado no es válido.');

            return;
        }

        if (! $user->hasRole($this->role)) {
            $fail('El usuario seleccionado no tiene el rol requerido.');

            return;
        }

        $belongsToSucursal = (int) $user->sucursal_id === $this->sucursalId
            || $user->sucursales()->where('sucursales.id', $this->sucursalId)->exists();

        if (! $belongsToSucursal) {
            $fail('El personal seleccionado no pertenece a la sucursal del cliente.');
        }
    }
}
