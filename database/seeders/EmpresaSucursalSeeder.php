<?php

namespace Database\Seeders;

use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\GymSetting;
use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Seeder;

class EmpresaSucursalSeeder extends Seeder
{
    public function run(): void
    {
        $empresa = Empresa::query()->firstOrCreate(
            ['ruc' => '20123456789'],
            ['razon_social' => 'Gimnacio Demo SAC'],
        );

        $principal = Sucursal::query()->firstOrCreate(
            ['codigo' => 'CENTRO'],
            [
                'empresa_id' => $empresa->id,
                'nombre' => 'Sucursal Centro',
                'direccion' => 'Av. Principal 123',
                'telefono' => '01-555-0001',
                'activa' => true,
            ],
        );

        $norte = Sucursal::query()->firstOrCreate(
            ['codigo' => 'NORTE'],
            [
                'empresa_id' => $empresa->id,
                'nombre' => 'Sucursal Norte',
                'direccion' => 'Av. Norte 456',
                'telefono' => '01-555-0002',
                'activa' => true,
            ],
        );

        foreach ([$principal, $norte] as $sucursal) {
            GymSetting::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'key' => 'debt.ignore_frozen',
                ],
                [
                    'value' => ['enabled' => false],
                ],
            );

            PaymentMethod::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'codigo' => 'efectivo',
                ],
                [
                    'nombre' => 'Efectivo',
                    'activo' => true,
                ],
            );

            PaymentMethod::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'codigo' => 'yape',
                ],
                [
                    'nombre' => 'Yape',
                    'activo' => true,
                ],
            );
        }
    }
}
