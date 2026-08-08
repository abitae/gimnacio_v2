<?php

namespace Database\Factories;

use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Models\Lead;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'telefono' => fake()->numerify('9########'),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'email' => fake()->optional()->safeEmail(),
            'estado' => 'nuevo',
            'stage_id' => CrmStage::factory(),
            'canal_origen' => fake()->randomElement(['web', 'referido', 'walk-in']),
        ];
    }
}
