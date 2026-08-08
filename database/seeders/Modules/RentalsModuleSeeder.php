<?php

namespace Database\Seeders\Modules;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\Rental;
use App\Models\User;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;

class RentalsModuleSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $vendedor = User::query()->where('email', 'vendedor@open9.dev')->first();

        $this->eachSucursal(function ($sucursal) use ($vendedor): void {
            $space = RentableSpace::query()
                ->where('sucursal_id', $sucursal->id)
                ->where('nombre', 'Cancha de fútbol 7')
                ->first();

            if ($space === null) {
                return;
            }

            $cliente = Cliente::query()
                ->where('sucursal_id', $sucursal->id)
                ->where('numero_documento', 'CLI-'.$sucursal->codigo.'-002')
                ->first();

            Rental::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'rentable_space_id' => $space->id,
                    'fecha' => now()->toDateString(),
                    'hora_inicio' => '18:00',
                    'hora_fin' => '19:00',
                ],
                [
                    'cliente_id' => $cliente?->id,
                    'nombre_externo' => $cliente ? null : 'Grupo amigos demo',
                    'documento_externo' => $cliente ? null : 'EXT-001',
                    'precio' => 120.00,
                    'estado' => 'confirmado',
                    'registrado_por' => $vendedor?->id,
                ],
            );

            Rental::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'rentable_space_id' => $space->id,
                    'fecha' => now()->addDay()->toDateString(),
                    'hora_inicio' => '09:00',
                    'hora_fin' => '10:00',
                ],
                [
                    'cliente_id' => $cliente?->id,
                    'precio' => 120.00,
                    'estado' => 'reservado',
                    'registrado_por' => $vendedor?->id,
                ],
            );
        });
    }
}
