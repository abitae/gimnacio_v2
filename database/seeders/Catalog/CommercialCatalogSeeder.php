<?php

namespace Database\Seeders\Catalog;

use App\Domains\Catalog\Models\Clase;
use App\Domains\Catalog\Models\Membresia;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;

class CommercialCatalogSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $this->eachSucursal(function ($sucursal): void {
            $membresias = [
                ['nombre' => 'Mensual', 'duracion_dias' => 30, 'precio' => 120.00],
                ['nombre' => 'Trimestral', 'duracion_dias' => 90, 'precio' => 320.00],
                ['nombre' => 'Anual', 'duracion_dias' => 365, 'precio' => 1100.00],
            ];

            foreach ($membresias as $data) {
                Membresia::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'nombre' => $data['nombre'],
                    ],
                    [
                        'descripcion' => "Plan {$data['nombre']} acceso ilimitado",
                        'duracion_dias' => $data['duracion_dias'],
                        'precio' => $data['precio'],
                        'acceso_ilimitado' => true,
                        'activa' => true,
                    ],
                );
            }

            $clases = [
                ['nombre' => 'Yoga matutino', 'sesiones' => 8, 'precio' => 80.00],
                ['nombre' => 'Spinning', 'sesiones' => 12, 'precio' => 95.00],
                ['nombre' => 'CrossFit grupal', 'sesiones' => 10, 'precio' => 110.00],
            ];

            foreach ($clases as $data) {
                Clase::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'nombre' => $data['nombre'],
                    ],
                    [
                        'descripcion' => "Paquete {$data['sesiones']} sesiones",
                        'sesiones' => $data['sesiones'],
                        'precio' => $data['precio'],
                        'activa' => true,
                    ],
                );
            }
        });
    }
}
