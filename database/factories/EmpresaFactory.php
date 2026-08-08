<?php

namespace Database\Factories;

use App\Domains\Shared\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empresa>
 */
class EmpresaFactory extends Factory
{
    protected $model = Empresa::class;

    public function definition(): array
    {
        return [
            'razon_social' => fake()->company(),
            'ruc' => fake()->numerify('20#########'),
            'logo_path' => null,
        ];
    }
}
