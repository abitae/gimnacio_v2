<?php

namespace App\Console\Commands\MigrateFromV1;

use App\Domains\Operations\Models\Caja;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Models\Venta;
use App\Domains\Operations\Models\VentaItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MigrateOperationsCommand extends BaseMigrateFromV1Command
{
    protected $signature = 'migrate:v1:operations
                            {--dry-run : Simula la migración sin escribir}
                            {--chunk=100 : Tamaño de lote}';

    protected $description = 'Migra productos, cajas y ventas desde v1.1 hacia v2 (M3/M4)';

    public function handle(): int
    {
        $productos = $this->migrateProductos();
        $cajas = $this->migrateCajas();
        $ventas = $this->migrateVentas();

        $this->info("Operaciones migradas: productos={$productos}, cajas={$cajas}, ventas={$ventas}");

        return self::SUCCESS;
    }

    private function migrateProductos(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('productos')) {
            $this->warn('Tabla v1 productos no encontrada.');

            return 0;
        }

        $count = 0;

        $this->v1()->table('productos')->orderBy('id')->chunkById($this->chunkSize(), function ($rows) use (&$count): void {
            foreach ($rows as $row) {
                $payload = [
                    'sucursal_id' => $row->sucursal_id ?? 1,
                    'codigo' => (string) ($row->codigo ?? "P{$row->id}"),
                    'nombre' => (string) ($row->nombre ?? "Producto {$row->id}"),
                    'precio_venta' => (float) ($row->precio_venta ?? $row->precio ?? 0),
                    'stock_actual' => (int) ($row->stock_actual ?? $row->stock ?? 0),
                    'stock_minimo' => (int) ($row->stock_minimo ?? 0),
                    'estado' => strtolower((string) ($row->estado ?? 'activo')) === 'inactivo' ? 'inactivo' : 'activo',
                ];

                if ($this->dryRun()) {
                    $this->logDryRun("producto v1_id={$row->id}");
                    $count++;

                    continue;
                }

                $existing = Producto::withoutGlobalScopes()
                    ->where('sucursal_id', $payload['sucursal_id'])
                    ->where('codigo', $payload['codigo'])
                    ->first();

                if ($existing) {
                    $existing->update($payload);
                } else {
                    Producto::withoutGlobalScopes()->forceCreate(array_merge($payload, ['id' => $row->id]));
                }

                $count++;
            }
        });

        return $count;
    }

    private function migrateCajas(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('cajas')) {
            $this->warn('Tabla v1 cajas no encontrada.');

            return 0;
        }

        $defaultUserId = User::query()->value('id') ?? 1;
        $count = 0;

        $this->v1()->table('cajas')->orderBy('id')->chunkById($this->chunkSize(), function ($rows) use (&$count, $defaultUserId): void {
            foreach ($rows as $row) {
                $payload = [
                    'sucursal_id' => $row->sucursal_id ?? 1,
                    'usuario_id' => $row->usuario_id ?? $defaultUserId,
                    'saldo_inicial' => (float) ($row->saldo_inicial ?? 0),
                    'saldo_final' => $row->saldo_final ?? null,
                    'fecha_apertura' => $row->fecha_apertura ?? now(),
                    'fecha_cierre' => $row->fecha_cierre ?? null,
                    'estado' => strtolower((string) ($row->estado ?? 'cerrada')) === 'abierta' ? 'abierta' : 'cerrada',
                ];

                if ($this->dryRun()) {
                    $this->logDryRun("caja v1_id={$row->id}");
                    $count++;

                    continue;
                }

                $existing = Caja::withoutGlobalScopes()->find($row->id);

                if ($existing) {
                    $existing->update($payload);
                } else {
                    Caja::withoutGlobalScopes()->forceCreate(array_merge($payload, ['id' => $row->id]));
                }

                $count++;
            }
        });

        return $count;
    }

    private function migrateVentas(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('ventas')) {
            $this->warn('Tabla v1 ventas no encontrada.');

            return 0;
        }

        $defaultUserId = User::query()->value('id') ?? 1;
        $count = 0;

        $this->v1()->table('ventas')->orderBy('id')->chunkById($this->chunkSize(), function ($rows) use (&$count, $defaultUserId): void {
            foreach ($rows as $row) {
                $numeroVenta = (string) ($row->numero_venta ?? "V{$row->id}");
                $payload = [
                    'sucursal_id' => $row->sucursal_id ?? 1,
                    'numero_venta' => $numeroVenta,
                    'cliente_id' => $row->cliente_id ?? null,
                    'caja_id' => $row->caja_id ?? Caja::withoutGlobalScopes()->value('id'),
                    'usuario_id' => $row->usuario_id ?? $defaultUserId,
                    'subtotal' => (float) ($row->subtotal ?? $row->total ?? 0),
                    'descuento' => (float) ($row->descuento ?? 0),
                    'igv' => (float) ($row->igv ?? 0),
                    'total' => (float) ($row->total ?? 0),
                    'es_credito' => (bool) ($row->es_credito ?? false),
                    'estado' => strtolower((string) ($row->estado ?? 'completada')) === 'anulada' ? 'anulada' : 'completada',
                    'fecha_venta' => $row->fecha_venta ?? now(),
                ];

                if ($this->dryRun()) {
                    $this->logDryRun("venta v1_id={$row->id}");
                    $count++;

                    continue;
                }

                if (! $payload['caja_id']) {
                    continue;
                }

                DB::transaction(function () use ($row, $payload, &$count): void {
                    $venta = Venta::withoutGlobalScopes()->find($row->id);

                    if ($venta) {
                        $venta->update($payload);
                    } else {
                        $venta = Venta::withoutGlobalScopes()->forceCreate(array_merge($payload, ['id' => $row->id]));
                    }

                    if ($this->v1()->getSchemaBuilder()->hasTable('venta_items')) {
                        $this->v1()->table('venta_items')->where('venta_id', $row->id)->orderBy('id')->each(function ($item) use ($venta, $payload): void {
                            VentaItem::query()->updateOrCreate(
                                ['venta_id' => $venta->id, 'item_id' => $item->item_id ?? $item->producto_id ?? 0, 'tipo_item' => $item->tipo_item ?? 'producto'],
                                [
                                    'sucursal_id' => $payload['sucursal_id'],
                                    'nombre_item' => (string) ($item->nombre_item ?? $item->nombre ?? 'Ítem'),
                                    'cantidad' => (int) ($item->cantidad ?? 1),
                                    'precio_unitario' => (float) ($item->precio_unitario ?? 0),
                                    'descuento' => (float) ($item->descuento ?? 0),
                                    'subtotal' => (float) ($item->subtotal ?? 0),
                                ],
                            );
                        });
                    }

                    $count++;
                });
            }
        });

        return $count;
    }
}
