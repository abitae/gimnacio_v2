<?php

namespace App\Domains\Catalog\Services;

use App\Domains\Catalog\Models\ProductoStockMovimiento;
use App\Domains\Operations\Models\Producto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class StockLedgerService
{
    public function registrarSalida(
        Producto $producto,
        int $cantidad,
        ?string $motivo = null,
        ?string $origenModulo = null,
        ?string $referenciaTipo = null,
        ?int $referenciaId = null,
    ): ProductoStockMovimiento {
        return $this->registrar($producto, 'salida', $cantidad, $motivo, $origenModulo, $referenciaTipo, $referenciaId);
    }

    public function registrarEntrada(
        Producto $producto,
        int $cantidad,
        ?string $motivo = null,
        ?string $origenModulo = null,
        ?string $referenciaTipo = null,
        ?int $referenciaId = null,
    ): ProductoStockMovimiento {
        return $this->registrar($producto, 'entrada', $cantidad, $motivo, $origenModulo, $referenciaTipo, $referenciaId);
    }

    public function registrarAjuste(
        Producto $producto,
        int $nuevoStock,
        ?string $motivo = null,
    ): ProductoStockMovimiento {
        $producto = Producto::query()->lockForUpdate()->findOrFail($producto->id);
        $stockAnterior = (int) $producto->stock_actual;
        $delta = abs($nuevoStock - $stockAnterior);

        if ($delta === 0) {
            throw new InvalidArgumentException('El stock no cambió.');
        }

        $tipo = $nuevoStock >= $stockAnterior ? 'entrada' : 'salida';

        return DB::transaction(function () use ($producto, $delta, $stockAnterior, $nuevoStock, $motivo): ProductoStockMovimiento {
            $producto->update(['stock_actual' => $nuevoStock]);

            return ProductoStockMovimiento::create([
                'producto_id' => $producto->id,
                'tipo' => 'ajuste',
                'cantidad' => $delta,
                'stock_anterior' => $stockAnterior,
                'stock_posterior' => $nuevoStock,
                'motivo' => $motivo ?? 'Ajuste manual de inventario',
                'origen_modulo' => 'catalogo',
                'usuario_id' => Auth::id(),
            ]);
        });
    }

    private function registrar(
        Producto $producto,
        string $tipo,
        int $cantidad,
        ?string $motivo,
        ?string $origenModulo,
        ?string $referenciaTipo,
        ?int $referenciaId,
    ): ProductoStockMovimiento {
        if ($cantidad <= 0) {
            throw new InvalidArgumentException('La cantidad debe ser mayor a cero.');
        }

        return DB::transaction(function () use ($producto, $tipo, $cantidad, $motivo, $origenModulo, $referenciaTipo, $referenciaId): ProductoStockMovimiento {
            $locked = Producto::query()->lockForUpdate()->findOrFail($producto->id);
            $stockAnterior = (int) $locked->stock_actual;

            if ($tipo === 'salida' && $stockAnterior < $cantidad) {
                throw new InvalidArgumentException('Stock insuficiente.');
            }

            $stockPosterior = $tipo === 'entrada'
                ? $stockAnterior + $cantidad
                : $stockAnterior - $cantidad;

            $locked->update(['stock_actual' => $stockPosterior]);

            return ProductoStockMovimiento::create([
                'producto_id' => $locked->id,
                'tipo' => $tipo,
                'cantidad' => $cantidad,
                'stock_anterior' => $stockAnterior,
                'stock_posterior' => $stockPosterior,
                'motivo' => $motivo,
                'origen_modulo' => $origenModulo,
                'referencia_tipo' => $referenciaTipo,
                'referencia_id' => $referenciaId,
                'usuario_id' => Auth::id(),
            ]);
        });
    }
}
