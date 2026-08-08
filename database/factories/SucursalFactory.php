<?php

namespace Database\Factories;

use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sucursal>
 */
class SucursalFactory extends Factory
{
    protected $model = Sucursal::class;

    public function definition(): array
    {
        return [
            'empresa_id' => Empresa::factory(),
            'nombre' => fake()->city().' Gym',
            'codigo' => strtoupper(fake()->unique()->bothify('SUC-###')),
            'direccion' => fake()->address(),
            'telefono' => fake()->phoneNumber(),
            'activa' => true,
        ];
    }

    public function inactiva(): static
    {
        return $this->state(fn () => ['activa' => false]);
    }
}
