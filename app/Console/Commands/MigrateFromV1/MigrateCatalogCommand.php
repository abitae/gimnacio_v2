<?php

namespace App\Console\Commands\MigrateFromV1;

use App\Domains\Catalog\Models\Clase;
use App\Domains\Catalog\Models\Membresia;

class MigrateCatalogCommand extends BaseMigrateFromV1Command
{
    protected $signature = 'migrate:v1:catalog
                            {--dry-run : Simula la migración sin escribir}
                            {--chunk=100 : Tamaño de lote}';

    protected $description = 'Migra catálogo membresías/clases desde v1.1 hacia v2';

    public function handle(): int
    {
        $membresias = $this->migrateMembresias();
        $clases = $this->migrateClases();

        $this->info("Catálogo migrado: membresías={$membresias}, clases={$clases}");

        return self::SUCCESS;
    }

    private function migrateMembresias(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('membresias')) {
            $this->warn('Tabla v1 membresias no encontrada.');

            return 0;
        }

        $count = 0;

        $this->v1()->table('membresias')->orderBy('id')->chunkById($this->chunkSize(), function ($rows) use (&$count): void {
            foreach ($rows as $row) {
                $payload = [
                    'sucursal_id' => $row->sucursal_id,
                    'nombre' => (string) ($row->nombre ?? $row->name ?? "Membresía {$row->id}"),
                    'descripcion' => $row->descripcion ?? null,
                    'duracion_dias' => (int) ($row->duracion_dias ?? 30),
                    'precio' => (float) ($row->precio ?? $row->precio_lista ?? 0),
                    'acceso_ilimitado' => (bool) ($row->acceso_ilimitado ?? true),
                    'activa' => strtolower((string) ($row->estado ?? 'activa')) === 'activa',
                ];

                if ($this->dryRun()) {
                    $this->logDryRun("membresia v1_id={$row->id}");
                    $count++;

                    continue;
                }

                $model = Membresia::withoutGlobalScopes()->find($row->id);

                if ($model) {
                    $model->update($payload);
                } else {
                    Membresia::withoutGlobalScopes()->forceCreate(array_merge($payload, ['id' => $row->id]));
                }
                $count++;
            }
        });

        return $count;
    }

    private function migrateClases(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('clases')) {
            $this->warn('Tabla v1 clases no encontrada.');

            return 0;
        }

        $count = 0;

        $this->v1()->table('clases')->orderBy('id')->chunkById($this->chunkSize(), function ($rows) use (&$count): void {
            foreach ($rows as $row) {
                $payload = [
                    'sucursal_id' => $row->sucursal_id,
                    'nombre' => (string) ($row->nombre ?? "Clase {$row->id}"),
                    'descripcion' => $row->descripcion ?? null,
                    'sesiones' => $row->sesiones ?? $row->sesiones_totales ?? null,
                    'precio' => (float) ($row->precio ?? 0),
                    'activa' => strtolower((string) ($row->estado ?? 'activo')) === 'activo',
                ];

                if ($this->dryRun()) {
                    $this->logDryRun("clase v1_id={$row->id}");
                    $count++;

                    continue;
                }

                $model = Clase::withoutGlobalScopes()->find($row->id);

                if ($model) {
                    $model->update($payload);
                } else {
                    Clase::withoutGlobalScopes()->forceCreate(array_merge($payload, ['id' => $row->id]));
                }
                $count++;
            }
        });

        return $count;
    }
}
