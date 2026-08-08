<?php

namespace App\Console\Commands\MigrateFromV1;

use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Models\Lead;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\Rental;

class MigrateExtendedModulesCommand extends BaseMigrateFromV1Command
{
    protected $signature = 'migrate:v1:extended
                            {--dry-run : Simula la migración sin escribir}
                            {--chunk=100 : Tamaño de lote}';

    protected $description = 'Migra módulos extendidos CRM/bienestar/alquileres desde v1.1 (M6, stubs)';

    public function handle(): int
    {
        $leads = $this->migrateLeads();
        $spaces = $this->migrateRentableSpaces();
        $rentals = $this->migrateRentals();

        $this->info("Módulos extendidos: leads={$leads}, espacios={$spaces}, alquileres={$rentals}");

        return self::SUCCESS;
    }

    private function migrateLeads(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('crm_leads')) {
            $this->warn('Tabla v1 crm_leads no encontrada (stub omitido).');

            return 0;
        }

        $count = 0;

        $this->v1()->table('crm_leads')->orderBy('id')->chunkById($this->chunkSize(), function ($rows) use (&$count): void {
            foreach ($rows as $row) {
                $stageId = $row->stage_id ?? CrmStage::query()->where('sucursal_id', $row->sucursal_id ?? 1)->value('id')
                    ?? CrmStage::query()->value('id');

                if (! $stageId) {
                    continue;
                }

                $payload = [
                    'sucursal_id' => $row->sucursal_id ?? 1,
                    'codigo' => $row->codigo ?? "L{$row->id}",
                    'nombres' => $row->nombres ?? 'Lead',
                    'apellidos' => $row->apellidos ?? 'Legacy',
                    'telefono' => $row->telefono ?? '000000000',
                    'estado' => $row->estado ?? 'nuevo',
                    'stage_id' => $stageId,
                ];

                if ($this->dryRun()) {
                    $this->logDryRun("lead v1_id={$row->id}");
                    $count++;

                    continue;
                }

                $existing = Lead::withoutGlobalScopes()->find($row->id);

                if ($existing) {
                    $existing->update($payload);
                } else {
                    Lead::withoutGlobalScopes()->forceCreate(array_merge($payload, ['id' => $row->id]));
                }

                $count++;
            }
        });

        return $count;
    }

    private function migrateRentableSpaces(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('rentable_spaces')) {
            $this->warn('Tabla v1 rentable_spaces no encontrada (stub omitido).');

            return 0;
        }

        $count = 0;

        $this->v1()->table('rentable_spaces')->orderBy('id')->chunkById($this->chunkSize(), function ($rows) use (&$count): void {
            foreach ($rows as $row) {
                $payload = [
                    'sucursal_id' => $row->sucursal_id ?? 1,
                    'nombre' => (string) ($row->nombre ?? "Espacio {$row->id}"),
                    'tipo' => $row->tipo ?? 'otro',
                    'precio' => $row->precio ?? null,
                    'estado' => $row->estado ?? 'activo',
                    'v1_id' => $row->id,
                ];

                if ($this->dryRun()) {
                    $this->logDryRun("espacio v1_id={$row->id}");
                    $count++;

                    continue;
                }

                RentableSpace::withoutGlobalScopes()->updateOrCreate(
                    ['v1_id' => $row->id],
                    $payload,
                );

                $count++;
            }
        });

        return $count;
    }

    private function migrateRentals(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('rentals')) {
            $this->warn('Tabla v1 rentals no encontrada (stub omitido).');

            return 0;
        }

        $count = 0;

        $this->v1()->table('rentals')->orderBy('id')->chunkById($this->chunkSize(), function ($rows) use (&$count): void {
            foreach ($rows as $row) {
                $spaceId = RentableSpace::withoutGlobalScopes()->where('v1_id', $row->rentable_space_id)->value('id')
                    ?? RentableSpace::withoutGlobalScopes()->find($row->rentable_space_id)?->id;

                if (! $spaceId) {
                    continue;
                }

                $payload = [
                    'sucursal_id' => $row->sucursal_id ?? 1,
                    'rentable_space_id' => $spaceId,
                    'cliente_id' => $row->cliente_id ?? null,
                    'fecha' => $row->fecha ?? now()->toDateString(),
                    'hora_inicio' => $row->hora_inicio ?? '08:00:00',
                    'hora_fin' => $row->hora_fin ?? '09:00:00',
                    'precio' => (float) ($row->precio ?? 0),
                    'estado' => $row->estado ?? 'reservado',
                    'v1_id' => $row->id,
                ];

                if ($this->dryRun()) {
                    $this->logDryRun("rental v1_id={$row->id}");
                    $count++;

                    continue;
                }

                Rental::withoutGlobalScopes()->updateOrCreate(
                    ['v1_id' => $row->id],
                    $payload,
                );

                $count++;
            }
        });

        return $count;
    }
}
