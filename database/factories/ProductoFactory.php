<?php

namespace Database\Factories;

use App\Domains\Operations\Models\Producto;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Producto>
 */
class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'codigo' => strtoupper(fake()->unique()->bothify('PRD-####')),
            'nombre' => fake()->words(2, true),
            'precio_venta' => fake()->randomFloat(2, 5, 50),
            'stock_actual' => fake()->numberBetween(10, 100),
            'stock_minimo' => 5,
            'estado' => 'activo',
        ];
    }
}
