<?php

namespace Database\Factories;

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Membresia>
 */
class MembresiaFactory extends Factory
{
    protected $model = Membresia::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'nombre' => fake()->words(2, true),
            'descripcion' => fake()->sentence(),
            'duracion_dias' => 30,
            'precio' => fake()->randomFloat(2, 50, 300),
            'acceso_ilimitado' => true,
            'activa' => true,
        ];
    }
}
