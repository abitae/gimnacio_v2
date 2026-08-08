<?php

namespace Database\Factories;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\Pago;
use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pago>
 */
class PagoFactory extends Factory
{
    protected $model = Pago::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'cliente_id' => Cliente::factory(),
            'user_id' => null,
            'payment_method_id' => PaymentMethod::factory(),
            'caja_id' => null,
            'monto' => fake()->randomFloat(2, 10, 200),
            'moneda' => 'PEN',
            'pagable_type' => Enrollment::class,
            'pagable_id' => Enrollment::factory(),
            'concepto' => 'Cobro de prueba',
            'referencia' => null,
            'paid_at' => now(),
        ];
    }
}
