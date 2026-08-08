<?php

namespace Database\Factories;

use App\Domains\Operations\Models\DiscountCoupon;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscountCoupon>
 */
class DiscountCouponFactory extends Factory
{
    protected $model = DiscountCoupon::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'codigo' => strtoupper(fake()->unique()->bothify('CUP-####')),
            'nombre' => fake()->words(2, true),
            'tipo_descuento' => 'porcentaje',
            'valor_descuento' => 10,
            'fecha_inicio' => now()->subDay(),
            'fecha_fin' => now()->addMonth(),
            'usos_maximos' => 100,
            'usos_actuales' => 0,
            'aplica_a' => 'pos',
            'estado' => 'activo',
        ];
    }
}
