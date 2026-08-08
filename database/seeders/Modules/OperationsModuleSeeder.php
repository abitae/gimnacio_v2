<?php

namespace Database\Seeders\Modules;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Operations\Models\Asistencia;
use App\Domains\Operations\Models\Caja;
use App\Models\User;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;

class OperationsModuleSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $cajaUser = User::query()->where('email', 'caja@open9.dev')->first();

        $this->eachSucursal(function ($sucursal) use ($cajaUser): void {
            if ($cajaUser !== null) {
                Caja::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'usuario_id' => $cajaUser->id,
                        'estado' => 'abierta',
                    ],
                    [
                        'saldo_inicial' => 200,
                        'fecha_apertura' => now()->startOfDay(),
                        'observaciones_apertura' => 'Apertura demo',
                    ],
                );
            }

            $cliente = Cliente::query()
                ->where('sucursal_id', $sucursal->id)
                ->where('numero_documento', 'CLI-'.$sucursal->codigo.'-001')
                ->first();

            $enrollment = $cliente
                ? Enrollment::query()
                    ->where('sucursal_id', $sucursal->id)
                    ->where('cliente_id', $cliente->id)
                    ->where('estado', 'activo')
                    ->first()
                : null;

            if ($cliente === null || $enrollment === null) {
                return;
            }

            Asistencia::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'cliente_id' => $cliente->id,
                    'enrollment_id' => $enrollment->id,
                    'fecha_hora_ingreso' => now()->startOfDay()->addHours(7),
                ],
                [
                    'origen' => 'manual',
                    'registrada_por' => $cajaUser?->id,
                ],
            );
        });
    }
}
