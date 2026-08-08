<?php

namespace Database\Factories;

use App\Domains\BioTime\Models\BioTimeAccessCommand;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BioTimeAccessCommand>
 */
class BioTimeAccessCommandFactory extends Factory
{
    protected $model = BioTimeAccessCommand::class;

    public function definition(): array
    {
        return [
            'sucursal_id' => Sucursal::factory(),
            'cliente_id' => Cliente::factory(),
            'emp_code' => strtoupper(fake()->bothify('CMD-####')),
            'action' => BioTimeAccessCommand::ACTION_ACTIVATE,
            'status' => BioTimeAccessCommand::STATUS_PENDING,
            'attempts' => 0,
        ];
    }
}
