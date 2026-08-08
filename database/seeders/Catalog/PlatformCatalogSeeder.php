<?php

namespace Database\Seeders\Catalog;

use App\Domains\Hr\Models\Empleado;
use App\Domains\Hr\Services\StaffProfileService;
use App\Domains\Shared\Models\ComprobanteConfig;
use App\Models\User;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;

class PlatformCatalogSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $staffProfileService = app(StaffProfileService::class);

        $this->eachSucursal(function ($sucursal) use ($staffProfileService): void {
            foreach ([
                ['tipo' => 'boleta', 'serie' => 'B001'],
                ['tipo' => 'factura', 'serie' => 'F001'],
            ] as $comprobante) {
                ComprobanteConfig::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'tipo' => $comprobante['tipo'],
                    ],
                    [
                        'serie' => $comprobante['serie'],
                        'activo' => true,
                    ],
                );
            }

            if ($sucursal->codigo !== 'CENTRO') {
                $empleados = [
                    [
                        'documento_numero' => 'EMP-'.$sucursal->codigo.'-001',
                        'nombres' => 'María',
                        'apellidos' => 'Recepción',
                        'cargo' => 'Recepcionista',
                    ],
                    [
                        'documento_numero' => 'EMP-'.$sucursal->codigo.'-002',
                        'nombres' => 'Carlos',
                        'apellidos' => 'Entrenador',
                        'cargo' => 'Trainer',
                    ],
                ];

                foreach ($empleados as $data) {
                    Empleado::query()->firstOrCreate(
                        [
                            'sucursal_id' => $sucursal->id,
                            'documento_numero' => $data['documento_numero'],
                        ],
                        [
                            'nombres' => $data['nombres'],
                            'apellidos' => $data['apellidos'],
                            'documento_tipo' => 'dni',
                            'cargo' => $data['cargo'],
                            'estado' => 'activo',
                        ],
                    );
                }

                return;
            }

            $userLinks = [
                'vendedor@open9.dev' => ['documento_numero' => 'VND-001', 'cargo' => 'Vendedor'],
                'trainer@open9.dev' => ['documento_numero' => 'TRN-001', 'cargo' => 'Trainer'],
                'nutricionista@open9.dev' => ['documento_numero' => 'NTR-001', 'cargo' => 'Nutricionista'],
            ];

            foreach ($userLinks as $email => $meta) {
                $user = User::query()->where('email', $email)->first();

                if ($user === null) {
                    continue;
                }

                $staffProfileService->syncFromUser($user, [
                    'documento_numero' => $meta['documento_numero'],
                    'cargo' => $meta['cargo'],
                ]);
            }

            Empleado::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'documento_numero' => 'EMP-'.$sucursal->codigo.'-LIM',
                ],
                [
                    'nombres' => 'Rosa',
                    'apellidos' => 'Limpieza',
                    'documento_tipo' => 'dni',
                    'cargo' => 'Limpieza',
                    'estado' => 'activo',
                    'user_id' => null,
                ],
            );
        });
    }
}
