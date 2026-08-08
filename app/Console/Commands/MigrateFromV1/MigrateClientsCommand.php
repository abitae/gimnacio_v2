<?php

namespace App\Console\Commands\MigrateFromV1;

use App\Domains\Clients\Models\Cliente;
use Illuminate\Support\Facades\DB;

class MigrateClientsCommand extends BaseMigrateFromV1Command
{
    protected $signature = 'migrate:v1:clients
                            {--dry-run : Simula la migración sin escribir}
                            {--chunk=100 : Tamaño de lote}';

    protected $description = 'Migra clientes desde gimnacio v1.1 hacia v2 (idempotente por v1_id)';

    public function handle(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('clientes')) {
            $this->error('La tabla v1 clientes no existe en la conexión v1.');

            return self::FAILURE;
        }

        $query = $this->v1()->table('clientes')->orderBy('id');
        $total = (clone $query)->count();
        $created = 0;
        $updated = 0;
        $skipped = 0;

        $this->info("Migrando {$total} clientes...");

        $query->chunkById($this->chunkSize(), function ($rows) use (&$created, &$updated, &$skipped): void {
            foreach ($rows as $row) {
                $payload = [
                    'sucursal_id' => $row->sucursal_id ?? 1,
                    'tipo_documento' => strtolower((string) ($row->tipo_documento ?? 'dni')),
                    'codigo_cliente' => (int) ($row->codigo_cliente ?? $row->id),
                    'numero_documento' => (string) $row->numero_documento,
                    'nombres' => (string) $row->nombres,
                    'apellidos' => (string) $row->apellidos,
                    'email' => $row->email,
                    'telefono' => $row->telefono,
                    'fecha_nacimiento' => $row->fecha_nacimiento ?? null,
                    'sexo' => $row->sexo,
                    'direccion' => $row->direccion,
                    'estado' => $this->mapEstado($row->estado_cliente ?? 'activo'),
                    'foto_path' => $row->foto ?? null,
                    'notas' => $row->observaciones ?? null,
                    'origen' => $row->origen ?? 'legacy',
                    'v1_id' => $row->id,
                ];

                $existing = Cliente::withoutGlobalScopes()->where('v1_id', $row->id)->first();

                if ($this->dryRun()) {
                    $this->logDryRun(($existing ? 'update' : 'create')." cliente v1_id={$row->id}");

                    continue;
                }

                DB::transaction(function () use ($payload, $existing, &$created, &$updated, &$skipped): void {
                    if ($existing) {
                        $existing->update($payload);
                        $updated++;

                        return;
                    }

                    try {
                        Cliente::withoutGlobalScopes()->create($payload);
                        $created++;
                    } catch (\Throwable) {
                        $skipped++;
                    }
                });
            }
        });

        $this->info("Clientes migrados: creados={$created}, actualizados={$updated}, omitidos={$skipped}");

        return self::SUCCESS;
    }

    private function mapEstado(string $estado): string
    {
        return match (strtolower($estado)) {
            'moroso' => 'moroso',
            'inactivo' => 'inactivo',
            default => 'activo',
        };
    }
}
