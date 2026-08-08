<?php

namespace Database\Factories;

use App\Domains\Catalog\Models\Clase;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Clase>
 */
class ClaseFactory extends Factory
{
    protected $model = Clase::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'nombre' => fake()->words(2, true),
            'descripcion' => fake()->sentence(),
            'sesiones' => fake()->numberBetween(4, 12),
            'precio' => fake()->randomFloat(2, 30, 200),
            'activa' => true,
        ];
    }
}
