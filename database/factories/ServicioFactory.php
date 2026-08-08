<?php

namespace Database\Factories;

use App\Domains\Operations\Models\Servicio;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Servicio>
 */
class ServicioFactory extends Factory
{
    protected $model = Servicio::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'codigo' => strtoupper(fake()->unique()->bothify('SRV-####')),
            'nombre' => fake()->words(2, true),
            'precio' => fake()->randomFloat(2, 10, 80),
            'estado' => 'activo',
        ];
    }
}
