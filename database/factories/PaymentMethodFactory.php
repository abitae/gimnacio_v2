<?php

namespace Database\Factories;

use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    protected $model = PaymentMethod::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'nombre' => fake()->randomElement(['Efectivo', 'Tarjeta', 'Yape', 'Plin']),
            'codigo' => strtoupper(fake()->unique()->bothify('PM-###')),
            'activo' => true,
        ];
    }
}
