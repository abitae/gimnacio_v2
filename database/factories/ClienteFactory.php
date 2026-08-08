<?php

namespace Database\Factories;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'tipo_documento' => 'dni',
            'numero_documento' => fake()->unique()->numerify('########'),
            'codigo_cliente' => fake()->unique()->numberBetween(100000, 999999999),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'telefono' => fake()->phoneNumber(),
            'fecha_nacimiento' => fake()->date(),
            'sexo' => fake()->randomElement(['masculino', 'femenino']),
            'direccion' => fake()->address(),
            'estado' => 'activo',
            'origen' => 'web',
        ];
    }
}
