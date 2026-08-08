<?php

namespace Database\Seeders\Catalog;

use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\RentableSpaceRate;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;

class RentalsCatalogSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $this->eachSucursal(function ($sucursal): void {
            $espacios = [
                [
                    'nombre' => 'Cancha de fútbol 7',
                    'tipo' => 'cancha',
                    'capacidad' => 14,
                    'precio' => 120.00,
                    'color' => '#22c55e',
                    'tarifa' => ['nombre' => 'Hora estándar', 'precio' => 120.00],
                ],
                [
                    'nombre' => 'Salón de eventos',
                    'tipo' => 'salon',
                    'capacidad' => 80,
                    'precio' => 350.00,
                    'color' => '#3b82f6',
                    'tarifa' => ['nombre' => 'Medio día', 'precio' => 350.00],
                ],
            ];

            foreach ($espacios as $data) {
                $space = RentableSpace::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'nombre' => $data['nombre'],
                    ],
                    [
                        'tipo' => $data['tipo'],
                        'capacidad' => $data['capacidad'],
                        'precio' => $data['precio'],
                        'estado' => 'activo',
                        'color_calendario' => $data['color'],
                    ],
                );

                RentableSpaceRate::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'rentable_space_id' => $space->id,
                        'nombre' => $data['tarifa']['nombre'],
                    ],
                    [
                        'tipo_tarifa' => 'hora',
                        'precio' => $data['tarifa']['precio'],
                    ],
                );
            }
        });
    }
}
