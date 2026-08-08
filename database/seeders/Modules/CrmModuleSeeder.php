<?php

namespace Database\Seeders\Modules;

use App\Domains\Crm\Models\Campaign;
use App\Domains\Crm\Models\CrmMessage;
use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Models\CrmTask;
use App\Domains\Crm\Models\Lead;
use App\Models\User;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CrmModuleSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $vendedor = User::query()->where('email', 'vendedor@open9.dev')->first();

        $this->eachSucursal(function ($sucursal) use ($vendedor): void {
            if ($vendedor === null) {
                return;
            }

            $stages = CrmStage::query()->orderBy('orden')->get()->keyBy('nombre');
            $defaultStage = $stages->firstWhere('is_default', true) ?? $stages->first();

            $leads = [
                [
                    'telefono' => '900111'.substr(crc32($sucursal->codigo.'-1'), 0, 3),
                    'nombres' => 'Pedro',
                    'apellidos' => 'Mendoza',
                    'stage' => 'Nuevo',
                ],
                [
                    'telefono' => '900222'.substr(crc32($sucursal->codigo.'-2'), 0, 3),
                    'nombres' => 'Lucía',
                    'apellidos' => 'Castro',
                    'stage' => 'Interesado',
                ],
                [
                    'telefono' => '900333'.substr(crc32($sucursal->codigo.'-3'), 0, 3),
                    'nombres' => 'Diego',
                    'apellidos' => 'Flores',
                    'stage' => 'Negociación',
                ],
            ];

            foreach ($leads as $data) {
                $stage = $stages->get($data['stage']) ?? $defaultStage;

                $lead = Lead::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'telefono' => $data['telefono'],
                    ],
                    [
                        'codigo' => 'LD-'.strtoupper(Str::random(6)),
                        'nombres' => $data['nombres'],
                        'apellidos' => $data['apellidos'],
                        'email' => strtolower($data['nombres']).'.demo@open9.dev',
                        'estado' => 'nuevo',
                        'stage_id' => $stage->id,
                        'canal_origen' => 'web',
                        'assigned_to' => $vendedor->id,
                    ],
                );

                CrmTask::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'lead_id' => $lead->id,
                        'tipo' => 'seguimiento',
                    ],
                    [
                        'fecha_hora_programada' => now()->addDay(),
                        'prioridad' => 'medium',
                        'estado' => 'pending',
                        'assigned_to' => $vendedor->id,
                        'created_by' => $vendedor->id,
                        'notas' => 'Seguimiento demo CRM',
                    ],
                );

                CrmMessage::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'lead_id' => $lead->id,
                        'canal' => 'whatsapp',
                    ],
                    [
                        'destino' => $lead->telefono,
                        'contenido' => 'Hola '.$lead->nombres.', te escribimos desde Gimnacio Demo.',
                        'estado' => 'enviado',
                        'enviado_at' => now()->subHours(2),
                        'created_by' => $vendedor->id,
                    ],
                );
            }

            Campaign::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'nombre' => 'Renovaciones próximas',
                ],
                [
                    'tipo' => 'renovacion',
                    'estado' => 'draft',
                    'filtros' => ['tipo' => 'renovacion', 'dias_renovacion' => 7],
                    'created_by' => $vendedor->id,
                ],
            );
        });
    }
}
