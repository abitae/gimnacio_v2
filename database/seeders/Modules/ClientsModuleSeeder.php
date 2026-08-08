<?php

namespace Database\Seeders\Modules;

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Services\ClienteCodigoGenerator;
use App\Models\User;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;

class ClientsModuleSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $vendedor = User::query()->where('email', 'vendedor@open9.dev')->first();
        $trainer = User::query()->where('email', 'trainer@open9.dev')->first();
        $nutricionista = User::query()->where('email', 'nutricionista@open9.dev')->first();
        $codigoGenerator = app(ClienteCodigoGenerator::class);

        $this->eachSucursal(function ($sucursal) use ($vendedor, $trainer, $nutricionista, $codigoGenerator): void {
            $membresia = Membresia::query()
                ->where('sucursal_id', $sucursal->id)
                ->where('nombre', 'Mensual')
                ->first();

            if ($membresia === null) {
                return;
            }

            $clientes = [
                [
                    'numero_documento' => 'CLI-'.$sucursal->codigo.'-001',
                    'nombres' => 'Ana',
                    'apellidos' => 'Torres',
                    'email' => 'ana.torres.demo@open9.dev',
                    'con_matricula' => true,
                ],
                [
                    'numero_documento' => 'CLI-'.$sucursal->codigo.'-002',
                    'nombres' => 'Luis',
                    'apellidos' => 'Ramírez',
                    'email' => 'luis.ramirez.demo@open9.dev',
                    'con_matricula' => true,
                ],
                [
                    'numero_documento' => 'CLI-'.$sucursal->codigo.'-003',
                    'nombres' => 'Sofía',
                    'apellidos' => 'Vega',
                    'email' => 'sofia.vega.demo@open9.dev',
                    'con_matricula' => false,
                ],
            ];

            foreach ($clientes as $data) {
                $cliente = Cliente::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'numero_documento' => $data['numero_documento'],
                    ],
                    [
                        'tipo_documento' => 'dni',
                        'codigo_cliente' => $codigoGenerator->generate(),
                        'nombres' => $data['nombres'],
                        'apellidos' => $data['apellidos'],
                        'email' => $data['email'],
                        'telefono' => '999000111',
                        'estado' => 'activo',
                        'origen' => 'demo',
                        'vendedor_id' => $vendedor?->id,
                        'trainer_id' => $trainer?->id,
                        'nutricionista_id' => $nutricionista?->id,
                    ],
                );

                if ($cliente->vendedor_id === null && $vendedor !== null) {
                    $cliente->update([
                        'vendedor_id' => $vendedor->id,
                        'trainer_id' => $trainer?->id,
                        'nutricionista_id' => $nutricionista?->id,
                    ]);
                }

                if (! $data['con_matricula']) {
                    continue;
                }

                $precio = (float) $membresia->precio;

                Enrollment::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'cliente_id' => $cliente->id,
                        'membresia_id' => $membresia->id,
                        'fecha_inicio' => now()->startOfMonth()->toDateString(),
                    ],
                    [
                        'plan_type' => 'membresia',
                        'plan_id' => $membresia->id,
                        'fecha_fin' => now()->startOfMonth()->addDays($membresia->duracion_dias)->toDateString(),
                        'precio' => $precio,
                        'descuento' => 0,
                        'total' => $precio,
                        'saldo_pendiente' => 0,
                        'modalidad_pago' => 'contado',
                        'estado' => 'activo',
                        'vendido_por' => $vendedor?->id,
                    ],
                );
            }
        });
    }
}
