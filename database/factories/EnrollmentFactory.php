<?php

namespace Database\Factories;

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    protected $model = Enrollment::class;

    public function definition(): array
    {
        $precio = fake()->randomFloat(2, 50, 300);
        $descuento = 0;

        return [
            'sucursal_id' => Sucursal::factory(),
            'cliente_id' => Cliente::factory(),
            'plan_type' => 'membresia',
            'plan_id' => 1,
            'membresia_id' => Membresia::factory(),
            'clase_id' => null,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addDays(30)->toDateString(),
            'precio' => $precio,
            'descuento' => $descuento,
            'total' => $precio - $descuento,
            'saldo_pendiente' => $precio - $descuento,
            'modalidad_pago' => 'contado',
            'estado' => 'activo',
        ];
    }
}
