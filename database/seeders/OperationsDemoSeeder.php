<?php

namespace Database\Seeders;

use App\Domains\Operations\Models\CategoriaProducto;
use App\Domains\Operations\Models\DiscountCoupon;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Models\Servicio;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Seeder;

class OperationsDemoSeeder extends Seeder
{
    public function run(): void
    {
        Sucursal::query()->each(function (Sucursal $sucursal): void {
            session(['sucursal_id' => $sucursal->id]);

            $categoria = CategoriaProducto::query()->firstOrCreate(
                ['sucursal_id' => $sucursal->id, 'nombre' => 'General'],
                ['estado' => 'activo'],
            );

            $productos = [
                ['codigo' => 'AGUA-500', 'nombre' => 'Agua 500ml', 'precio' => 2.50, 'stock' => 100],
                ['codigo' => 'PROT-60', 'nombre' => 'Proteína barra', 'precio' => 8.00, 'stock' => 40],
                ['codigo' => 'TOALLA', 'nombre' => 'Toalla alquiler', 'precio' => 3.00, 'stock' => 30],
            ];

            foreach ($productos as $data) {
                Producto::query()->firstOrCreate(
                    ['sucursal_id' => $sucursal->id, 'codigo' => $data['codigo']],
                    [
                        'categoria_id' => $categoria->id,
                        'nombre' => $data['nombre'],
                        'precio_venta' => $data['precio'],
                        'stock_actual' => $data['stock'],
                        'stock_minimo' => 5,
                        'estado' => 'activo',
                    ],
                );
            }

            $servicios = [
                ['codigo' => 'LOCKER-DIA', 'nombre' => 'Locker por día', 'precio' => 5.00],
                ['codigo' => 'EVAL-NUTRI', 'nombre' => 'Evaluación nutricional', 'precio' => 35.00],
            ];

            foreach ($servicios as $data) {
                Servicio::query()->firstOrCreate(
                    ['sucursal_id' => $sucursal->id, 'codigo' => $data['codigo']],
                    [
                        'nombre' => $data['nombre'],
                        'precio' => $data['precio'],
                        'estado' => 'activo',
                    ],
                );
            }

            DiscountCoupon::query()->firstOrCreate(
                ['sucursal_id' => $sucursal->id, 'codigo' => 'BIENVENIDO10'],
                [
                    'nombre' => 'Bienvenida 10%',
                    'tipo_descuento' => 'porcentaje',
                    'valor_descuento' => 10,
                    'fecha_inicio' => now()->subMonth(),
                    'fecha_fin' => now()->addYear(),
                    'usos_maximos' => 500,
                    'aplica_a' => 'pos',
                    'estado' => 'activo',
                ],
            );

            DiscountCoupon::query()->firstOrCreate(
                ['sucursal_id' => $sucursal->id, 'codigo' => 'CAFE5'],
                [
                    'nombre' => 'Descuento cafetín S/5',
                    'tipo_descuento' => 'monto_fijo',
                    'valor_descuento' => 5,
                    'fecha_inicio' => now()->subMonth(),
                    'fecha_fin' => now()->addYear(),
                    'usos_maximos' => 200,
                    'aplica_a' => 'pos',
                    'estado' => 'activo',
                ],
            );
        });

        session()->forget('sucursal_id');
    }
}
