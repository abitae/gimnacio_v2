<?php

namespace App\Console\Commands\MigrateFromV1;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Operations\Models\Asistencia;
use App\Models\User;

class MigrateAttendanceCommand extends BaseMigrateFromV1Command
{
    protected $signature = 'migrate:v1:attendance
                            {--dry-run : Simula la migración sin escribir}
                            {--chunk=100 : Tamaño de lote}';

    protected $description = 'Migra asistencias de clientes desde v1.1 hacia v2 (M5)';

    public function handle(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('asistencias')) {
            $this->error('La tabla v1 asistencias no existe en la conexión v1.');

            return self::FAILURE;
        }

        $defaultUserId = User::query()->value('id');
        $count = 0;

        $this->v1()->table('asistencias')->orderBy('id')->chunkById($this->chunkSize(), function ($rows) use (&$count, $defaultUserId): void {
            foreach ($rows as $row) {
                $clienteId = Cliente::withoutGlobalScopes()->where('v1_id', $row->cliente_id)->value('id')
                    ?? Cliente::withoutGlobalScopes()->find($row->cliente_id)?->id;

                if (! $clienteId) {
                    continue;
                }

                $enrollmentId = null;

                if ($row->cliente_matricula_id ?? null) {
                    $enrollmentId = Enrollment::withoutGlobalScopes()->where('v1_id', $row->cliente_matricula_id)->value('id');
                }

                $payload = [
                    'sucursal_id' => $row->sucursal_id ?? 1,
                    'cliente_id' => $clienteId,
                    'enrollment_id' => $enrollmentId,
                    'fecha_hora_ingreso' => $row->fecha_hora_ingreso ?? $row->fecha_ingreso ?? now(),
                    'fecha_hora_salida' => $row->fecha_hora_salida ?? $row->fecha_salida ?? null,
                    'origen' => $row->origen ?? 'manual',
                    'registrada_por' => $row->registrada_por ?? $defaultUserId,
                ];

                if ($this->dryRun()) {
                    $this->logDryRun("asistencia v1_id={$row->id}");
                    $count++;

                    continue;
                }

                $existing = Asistencia::withoutGlobalScopes()->find($row->id);

                if ($existing) {
                    $existing->update($payload);
                } else {
                    Asistencia::withoutGlobalScopes()->forceCreate(array_merge($payload, ['id' => $row->id]));
                }

                $count++;
            }
        });

        $this->info("Asistencias migradas: {$count}");

        return self::SUCCESS;
    }
}
