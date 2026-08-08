<?php

namespace Database\Factories;

use App\Domains\Hr\Models\Empleado;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empleado>
 */
class EmpleadoFactory extends Factory
{
    protected $model = Empleado::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'documento_tipo' => 'dni',
            'documento_numero' => fake()->unique()->numerify('########'),
            'cargo' => fake()->randomElement(['Recepcionista', 'Trainer', 'Cajero']),
            'estado' => 'activo',
        ];
    }
}
